<?php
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
		'color-wheel' => array(
			'title' => 'Colour Wheel & Palette Generator',
			'h1'    => 'Colour wheel and palette generator',
			'desc'  => 'Build harmonious palettes on an interactive colour wheel. Harmony rules, contrast data and copy-ready CSS. Free, browser-based, no signup.',
			'lede'  => 'Pick a base colour, choose a harmony rule, and get a balanced palette with contrast data and copy-ready CSS. Everything runs in your browser.',
			'css' => <<<'TDT_COLOR_WHEEL_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{box-sizing:border-box;margin:0;padding:0}.tdt-app, .tdt-app{height:100%;font-family:var(--font-sans);background:var(--canvas);color:var(--ink);overflow:hidden}.tdt-app{display:flex}.tdt-app ::-webkit-scrollbar{width:6px}.tdt-app ::-webkit-scrollbar-track{background:transparent}.tdt-app ::-webkit-scrollbar-thumb{background:var(--line);border-radius:3px}.tdt-app button{font-family:var(--font-sans)}.tdt-app .theme-toggle{position:fixed;top:var(--s-4);right:var(--s-4);z-index:50;width:36px;height:36px;border-radius:var(--r-sm);background:var(--paper);border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s var(--ease-spring);font-size:16px}.tdt-app .theme-toggle:hover{background:var(--wash);color:var(--ink)}.tdt-app .app{display:flex;width:100%;height:100vh}.tdt-app .sidebar{width:380px;min-width:380px;height:100vh;background:var(--paper);display:flex;flex-direction:column;border-right:1px solid var(--line);overflow-y:auto;z-index:10}.tdt-app .sidebar-header{padding:var(--s-6) var(--s-5) var(--s-4)}.tdt-app .sidebar-header h1{font-family:var(--font-display);font-size:var(--fs-xl);font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-1)}.tdt-app .sidebar-header p{font-size:var(--fs-sm);color:var(--sub);line-height:var(--lh-body)}.tdt-app .main-panel{flex:1;height:100vh;display:flex;flex-direction:column;position:relative;overflow:hidden}.tdt-app .tabs{display:flex;gap:0;border-bottom:1px solid var(--line);padding:0 var(--s-5);overflow-x:auto;flex-shrink:0}.tdt-app .tab{padding:var(--s-3) var(--s-3);font-size:var(--fs-sm);font-weight:var(--fw-medium);color:var(--faint);cursor:pointer;border-bottom:2px solid transparent;transition:all .2s var(--ease-spring);display:flex;align-items:center;gap:6px;white-space:nowrap;user-select:none}.tdt-app .tab:hover{color:var(--ink-2)}.tdt-app .tab.active{color:var(--ink);border-bottom-color:var(--accent)}.tdt-app .tab svg{width:16px;height:16px}.tdt-app .wheel-panel{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:var(--s-5);position:relative}.tdt-app .wheel-container{position:relative;width:320px;height:320px}.tdt-app .wheel-container svg{width:100%;height:100%;cursor:crosshair}.tdt-app .wheel-center{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:60px;height:60px;border-radius:50%;background:var(--paper);border:3px solid var(--line);display:flex;align-items:center;justify-content:center;font-size:var(--fs-xs);font-weight:var(--fw-bold);font-family:var(--font-mono);color:var(--ink);z-index:5;pointer-events:none;box-shadow:0 2px 12px rgba(0,0,0,.15)}.tdt-app .wheel-node{cursor:grab;transition:filter .15s}.tdt-app .wheel-node:hover{filter:brightness(1.15)}.tdt-app .wheel-node:active{cursor:grabbing}.tdt-app .harmony-bar{display:flex;gap:var(--s-2);padding:var(--s-4) var(--s-5);border-top:1px solid var(--line);flex-wrap:wrap;flex-shrink:0}.tdt-app .harmony-btn{padding:6px var(--s-3);border-radius:var(--r);font-size:var(--fs-xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2);user-select:none}.tdt-app .harmony-btn:hover{border-color:var(--faint);color:var(--ink)}.tdt-app .harmony-btn.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .palette-strip{display:flex;height:80px;border-top:1px solid var(--line);flex-shrink:0}.tdt-app .palette-strip .strip-color{flex:1;cursor:pointer;position:relative;transition:flex .2s var(--ease-spring);display:flex;align-items:flex-end;justify-content:center;padding-bottom:6px}.tdt-app .palette-strip .strip-color:hover{flex:1.3}.tdt-app .palette-strip .strip-label{font-size:10px;font-weight:var(--fw-bold);font-family:var(--font-mono);text-shadow:0 1px 3px rgba(0,0,0,.5);pointer-events:none}.tdt-app .panel-section{padding:var(--s-4) var(--s-5);border-bottom:1px solid var(--line)}.tdt-app .panel-label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi)}.tdt-app .color-values{display:flex;flex-direction:column;gap:var(--s-2)}.tdt-app .color-row{display:flex;align-items:center;gap:var(--s-2);background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-2) var(--s-3);font-size:var(--fs-xs)}.tdt-app .color-row .label{font-weight:var(--fw-semi);color:var(--faint);width:32px;flex-shrink:0;text-transform:uppercase;font-size:10px;letter-spacing:var(--ls-caps)}.tdt-app .color-row .value{flex:1;font-family:var(--font-mono);color:var(--ink);cursor:pointer;word-break:break-all}.tdt-app .color-row .value:hover{color:var(--accent)}.tdt-app .color-row .hex-edit-input{flex:1;font-family:var(--font-mono);font-size:inherit;color:var(--ink);background:transparent;border:none;padding:0;outline:none;cursor:text;min-width:0}.tdt-app .color-row .hex-edit-input:focus{color:var(--accent)}.tdt-app .color-row .copy-btn{width:28px;height:28px;border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--faint);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.15s;flex-shrink:0;font-size:12px}.tdt-app .color-row .copy-btn:hover{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .slider-group{margin-bottom:var(--s-3)}.tdt-app .slider-group label{display:flex;justify-content:space-between;font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:6px;font-weight:var(--fw-semi)}.tdt-app .slider-group input[type=range]{width:100%;-webkit-appearance:none;height:6px;border-radius:3px;background:var(--line);outline:none}.tdt-app .slider-group input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:18px;height:18px;border-radius:50%;background:var(--accent);cursor:pointer;border:3px solid var(--paper);box-shadow:0 1px 4px rgba(0,0,0,.2)}.tdt-app .contrast-grid{display:grid;gap:2px;margin-top:var(--s-2)}.tdt-app .contrast-cell{aspect-ratio:1;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:var(--fw-bold);font-family:var(--font-mono)}.tdt-app .cb-row{display:flex;gap:var(--s-2);flex-wrap:wrap}.tdt-app .cb-chip{padding:4px 10px;border-radius:var(--r);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2)}.tdt-app .cb-chip:hover{border-color:var(--faint)}.tdt-app .cb-chip.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .preview-section{padding:var(--s-4) var(--s-5);border-bottom:1px solid var(--line)}.tdt-app .preview-card{border-radius:var(--r);overflow:hidden;border:1px solid var(--line);margin-top:var(--s-2)}.tdt-app .preview-hero{padding:var(--s-6) var(--s-5);text-align:center}.tdt-app .preview-hero h3{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-2)}.tdt-app .preview-hero p{font-size:var(--fs-sm);opacity:.8}.tdt-app .preview-btn{display:inline-block;padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);font-size:var(--fs-sm);font-weight:var(--fw-semi);margin-top:var(--s-3);border:none;cursor:pointer}.tdt-app .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}.tdt-app .modal-overlay.show{display:flex}.tdt-app .modal{background:var(--paper);border-radius:var(--r-lg);padding:var(--s-7);max-width:560px;width:90%;max-height:85vh;overflow-y:auto;position:relative}.tdt-app .modal h2{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-5);letter-spacing:var(--ls-heading)}.tdt-app .modal-close{position:absolute;top:var(--s-4);right:var(--s-4);width:32px;height:32px;border-radius:var(--r-sm);background:var(--wash);border:none;color:var(--ink-2);cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring)}.tdt-app .modal-close:hover{background:var(--line)}.tdt-app .history-row{display:flex;gap:2px;height:28px;border-radius:var(--r-sm);overflow:hidden;cursor:pointer;margin-bottom:var(--s-2);border:1px solid transparent;transition:.15s var(--ease-spring)}.tdt-app .history-row:hover{border-color:var(--accent)}.tdt-app .history-row div{flex:1}.tdt-app .toast{position:fixed;bottom:var(--s-6);left:50%;transform:translateX(-50%) translateY(100px);background:var(--ink);color:var(--paper);padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-sm);z-index:200;transition:all .3s var(--ease-spring);pointer-events:none}.tdt-app .toast.show{transform:translateX(-50%) translateY(0)}.tdt-app .btn-primary{padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);background:var(--accent);color:#fff;border:none;font-size:var(--fs-sm);font-weight:var(--fw-semi);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-primary:hover{background:var(--accent2)}.tdt-app .btn-outline{padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--ink-2);font-size:var(--fs-sm);font-weight:var(--fw-medium);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-outline:hover{background:var(--wash);color:var(--ink)}.tdt-app .tool-btn{height:32px;padding:0 var(--s-3);border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .15s var(--ease-spring);gap:4px;font-size:var(--fs-xs);font-weight:var(--fw-medium);font-family:var(--font-sans)}.tdt-app .tool-btn:hover{background:var(--wash);color:var(--ink)}


@media(max-width:900px){.tdt-app .app{flex-direction:column;overflow:auto}.tdt-app .sidebar{width:100%;min-width:auto;height:auto;border-right:none;border-bottom:1px solid var(--line)}.tdt-app .main-panel{height:auto;min-height:70vh}.tdt-app .wheel-container{width:260px;height:260px}.tdt-app .palette-strip{height:60px}
}

/* Tool-specific tokens the site does not define, scoped to the wrapper. */
.tdt-app{
  --accent2:#4f6fff;
  --green:var(--free);
  --red:#B42318;
  --sidebar-w:100%;
  --angle:90deg;
  --anim-speed:6s;
}
:root[data-theme="dark"] .tdt-app{
  --accent2:#9DB4FF;
  --green:#4ADE80;
  --red:#FF6B6B;
}

/* These are authored as full-viewport apps: html/body carry height:100% and
   overflow:hidden, and inner panels use 100vh. That has to be undone here, but
   the first attempt over-corrected: a fixed height plus overflow:hidden — and
   `contain:paint`, which clips as well — meant anything taller than the box was
   cut off and unreachable. Whole panels were hidden below the fold of a box
   that could not scroll.

   So the app now sizes to its content and clips nothing. min-height still
   reserves space before the JS runs, which is what keeps CLS down, but it is a
   floor rather than a ceiling.

   `isolation:isolate` gives the stacking context that keeps the tools' own
   z-index values from fighting the site header, without the clipping that
   `contain:paint` brought with it. */
.tdt-app{
  position:relative;
  isolation:isolate;
  min-height:clamp(520px, 62vh, 760px);
  height:auto;
  overflow:visible;
  contain:none;
  /* Sized to the CONTAINER, never the viewport. The old
     `min(100vw - gutters, --max)` measured against the viewport while the page
     content sits in a WordPress is-layout-constrained wrapper, so the tool and
     the text around it were different widths and their edges never lined up.
     100vw also counts the scrollbar, which is what produced the horizontal
     scroll on a page tall enough to have one. */
  width:100%;
  max-width:100%;
  margin-inline:0;
  /* Clear the sticky header when jumped to, and give the tool real air above
     it rather than sitting tight under the menu bar. */
  margin-block:var(--s-7) var(--s-8);
  scroll-margin-top:96px;
  /* A much lighter capsule. The heavy glass panel plus border plus shadow read
     as a window bolted onto the page; the tool should feel like part of it. */
  background:transparent;
  border:none;
  border-radius:0;
  box-shadow:none;
  backdrop-filter:none;
  -webkit-backdrop-filter:none;
}

/* Their 100vh panels expand to fit instead of scrolling inside a fixed box. */
.tdt-app .app,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area{
  height:auto !important;
  max-height:none !important;
  min-height:0;
  overflow:visible !important;
}
.tdt-app .app{
  width:100%;
  max-width:100%;
  align-items:stretch;
  gap:var(--s-5);
}

/* Flex and grid children default to min-width:auto, which refuses to shrink
   below their content — the usual cause of horizontal overflow in a flex
   layout. This lets every panel shrink to the available width instead of
   pushing the page sideways. */
.tdt-app .app > *,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area,
.tdt-app .gg-container,
.tdt-app .gg-container > *{
  min-width:0;
  max-width:100%;
}

/* Anything genuinely wider than the column — a code block, a wide table —
   scrolls inside its own box rather than the page. */
.tdt-app pre,
.tdt-app code,
.tdt-app .gg-export-box,
.tdt-app table{ max-width:100%; overflow-x:auto; }

/* Dialogs shipped at fixed 560-640px, which overflows a 360px phone. Cap them
   to the viewport with a gutter either side. */
.tdt-app .modal,
.tdt-app .modal-content,
.tdt-app [role="dialog"]{
  max-width:min(100% - (2 * var(--s-4)), 640px);
  box-sizing:border-box;
}

/* Canvases and SVGs should never force the layout wider than its column. */
.tdt-app canvas,
.tdt-app svg,
.tdt-app img{ max-width:100%; }

/* Air. The panels sat flush against each other inside the old box; now they
   are separate surfaces with room to breathe. */
/* ONE rule for the panel surface across all three tools. The gradient tool's
   sections are listed here rather than styled separately, so "same design
   language" is guaranteed by construction instead of by keeping two sets of
   values in sync by hand. */
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .controls-card,
.tdt-app .gg-controls-section,
.tdt-app .gg-preview-section{
  background:var(--paper);
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  box-shadow:var(--shadow);
  padding:var(--s-6);
}
.tdt-app .sidebar{ border-right:1px solid var(--line) !important; }
.tdt-app .wheel-panel{ padding:var(--s-7) var(--s-5); }

/* The wheel is the hero control and shipped at a fixed 320px.

   The first attempt used clamp(300px, 44vmin, 520px), but vmin is measured
   against the VIEWPORT, not the panel the wheel sits in — so on a normal
   window it resolved to about 300px and the wheel never grew, leaving most
   of the canvas empty above and below it.

   Sized against the panel instead: 92% of the available width, capped so it
   stays sensible on a very wide screen. aspect-ratio keeps it circular
   without needing a matching height.

   The 760px width cap doubles as a height cap (aspect-ratio 1/1), which on
   a short-but-wide viewport — 1440x900 is a common laptop size — pushed
   the bottom of the wheel ~380px below the fold. 74vh holds it to roughly
   three quarters of the visible window on screens that short, while doing
   nothing on anything taller: at 1080px height 74vh is already past 760,
   so the width-driven cap keeps winning there. */
.tdt-app .wheel-container{
  width:min(92%, 760px, 74vh) !important;
  height:auto !important;
  aspect-ratio:1 / 1;
  max-width:100%;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The wheel panel gets the leftover height, so centre the wheel in it and
   stop the padding eating the space the wheel could be using. */
.tdt-app .wheel-panel{
  padding:var(--s-4) !important;
  justify-content:center;
}

/* The palette strip was a fixed 80px, which reads as an afterthought under a
   large wheel. Taller, so the colours are actually judgeable, and the hex
   labels get room to breathe. */
.tdt-app .palette-strip{
  height:clamp(104px, 13vh, 148px) !important;
  flex-shrink:0;
}
.tdt-app .palette-strip .swatch-hex,
.tdt-app .palette-strip [class*="hex"]{
  font-size:var(--fs-xs);
  font-family:var(--font-mono);
}

/* Four tabs did not fit the rail, so "Export" was clipped. Let them shrink
   and wrap rather than overflow. */
.tdt-app .tabs{
  flex-wrap:wrap;
  overflow-x:visible;
  padding:0 var(--s-4);
}
.tdt-app .tab{
  padding:var(--s-3) var(--s-2) !important;
  white-space:nowrap;
}

/* The rails were hard 380-400px, which starved the main panel. */
.tdt-app .sidebar{
  width:clamp(320px, 30%, 420px) !important;
  min-width:0 !important;
}
.tdt-app .main-panel,
.tdt-app .preview-area{ min-width:0; }
.tdt-app--gradient-generator .preview-area{ height:min(40vh, 380px) !important; }

@media(max-width:900px){
  .tdt-app{ min-height:0; margin-block:var(--s-5) var(--s-6); }
  .tdt-app .app{ flex-direction:column; }
  .tdt-app .sidebar{ width:100% !important; }
  .tdt-app .wheel-container{
    width:min(86%, 360px) !important;
    height:auto !important;
  }
  /* 44px is the accessibility floor for touch targets. */
  .tdt-app button,
  .tdt-app .tab{ min-height:44px; }
}

/* ==========================================================================
   SHARED TOOL LAYOUT
   Appended to every tool by build.py, after the tool's own scoped CSS and
   before its per-tool _enhance.css — so it overrides the original authors'
   layout decisions, and a tool that genuinely needs to differ can still say
   so last.

   The five tools were written by different people to different assumptions.
   Measured at 1440px before this file existed:

     tool                shell   rail        canvas   container
     colour wheel        flex    365          827      1216
     contrast checker    flex    365          827      1216
     gradient            grid    341          771      1216
     CMF spec sheet      grid    320 (!)     1006      1392
     invoice             grid    684          684      1392

   Three different container widths, four different rail widths, two shell
   mechanisms, and collapse breakpoints at 900px and 1024px — so at ~1000px
   the CMF sheet was stacked while the others were still side by side. This
   normalises all of it.

   What is deliberately NOT normalised: the invoice tool stays a 50/50 split.
   Its left pane is a full form and its right pane is a document, not a
   control rail and a canvas. Forcing it into a 300px rail would be
   consistency at the cost of usability. It shares every other token.
   ========================================================================== */

.tdt-app{
  /* One rail width, fluid between a comfortable minimum and a sensible cap.
     The percentage keeps it proportional on very wide screens without ever
     letting controls dominate the canvas. */
  --tool-rail:clamp(284px, 26%, 368px);
  --tool-gap:0px;
  --tool-pad:var(--s-5);

  /* One container width, matching the site's own content column (--max) so
     the tool's edges line up with the header pill, the cross-tool nav and
     the copy below it. Two of the five were running 176px wider than
     everything else on the page. */
  width:100%;
  /* 1376px, not --max (1440) — the net width after --max's own 64px desktop
     gutter pair, same relationship as before at the old 1280/1216 pair.
     The three Elementor-built tool pages sit inside a container that
     already subtracts that gutter, so they render at 1376 no matter what
     is set here; matching the number makes this a no-op on those pages and
     keeps the two ordinary WP pages on the same edge instead of running
     wider. If --max (snippet_css_v2.php) ever changes again, this number
     has to move with it — nothing derives it automatically. */
  max-width:1376px;
  margin-inline:auto;

  /* An alias, not a duplicate. gradient_generator_enhance.css needs to point
     its own --accent at the site's --accent, but writing that directly as
     `--accent:var(--accent)` on the same selector that already redefines
     --accent is a self-reference — CSS treats it as a cycle and the whole
     chain resolves to nothing, which is exactly what was happening (see
     that file's comment). Captured here, one level up, where --accent is
     still unambiguously the site's own inherited value, so anything below
     can reach it under a name nothing else redefines. */
  --tdt-site-accent:var(--accent);
}

/* --------------------------------------------------------------- shells --
   .app covers the wheel, the contrast checker and the CMF sheet.
   minmax(0,1fr) on the canvas is load-bearing: a grid track defaults to
   min-content, so a wide table or a long unbroken string inside the canvas
   would otherwise push the whole shell past its container instead of
   scrolling inside its own box. */
.tdt-app .app{
  display:grid !important;
  grid-template-columns:var(--tool-rail) minmax(0,1fr) !important;
  flex-direction:row;
  width:100%; max-width:100%;
  height:auto; min-height:0; max-height:none;
  align-items:stretch;
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  background:var(--paper);
  overflow:hidden;
}

/* The rail: same surface and same divider in every tool. */
.tdt-app .app > .sidebar{
  width:auto; min-width:0; max-width:none;
  height:auto; max-height:none;
  background:var(--paper);
  border-right:1px solid var(--line);
  overflow:visible;
}

/* The canvas. min-height stops it collapsing shorter than the rail and
   leaving a ragged empty panel beside a tall column of controls. */
.tdt-app .app > .main-panel{
  min-width:0; width:auto;
  height:auto; max-height:none;
  min-height:520px;
  overflow:visible;
}

/* ------------------------------------------------------------- controls --
   Fields and controls inherit the site's form language rather than each
   tool's own, so a slider in the gradient tool and a slider in the wheel
   look like the same control. */
.tdt-app input[type="text"],
.tdt-app input[type="email"],
.tdt-app input[type="number"],
.tdt-app input[type="tel"],
.tdt-app input[type="date"],
.tdt-app input[type="search"],
.tdt-app select,
.tdt-app textarea{
  font-family:var(--font-sans);
  border-radius:var(--r-sm);
}

/* --------------------------------------------------------- canvas header --
   The primary export action lived in a different place in every tool: a
   sidebar tab (wheel, gradient), a row above the document (invoice), a row
   above the generated table (CMF) — and nowhere at all on the contrast
   checker, which only had per-value Copy buttons. One slot now: a header
   strip at the top of the canvas, title on the left, the export action on
   the right, same button in every tool regardless of what it triggers
   underneath. CMF and invoice already had a row roughly this shape, so
   they get this class added to their own markup rather than a new one.

   !important throughout: the gradient tool resets every descendant of its
   wrapper with `#wp-gradient-tool-wrapper * { margin:0; padding:0; }` — an
   ID selector, which outranks any number of classes regardless of source
   order. Without !important this class rendered as an unpadded, colourless
   sliver of text on that one tool while looking correct on the other four. */
.tdt-app .tdt-canvas-header{
  display:flex !important; align-items:center !important; justify-content:space-between !important;
  flex-wrap:wrap; gap:var(--s-3) !important;
  padding-bottom:var(--s-4) !important; margin-bottom:var(--s-4) !important;
  border-bottom:1px solid var(--line) !important;
}
.tdt-app .tdt-canvas-header__title{
  font-weight:var(--fw-semi); font-size:var(--fs-sm) !important; color:var(--ink) !important;
}
.tdt-app .tdt-canvas-header__actions{ display:flex !important; gap:var(--s-2) !important; flex-wrap:wrap; }
.tdt-app .tdt-export-btn{
  display:inline-flex !important; align-items:center !important; gap:6px !important;
  padding:var(--s-2) var(--s-4) !important; border-radius:var(--r-sm) !important;
  background:var(--accent) !important; color:var(--accent-ink) !important; border:1px solid transparent !important;
  font-weight:var(--fw-medium) !important; font-size:var(--fs-sm) !important; font-family:var(--font-sans);
  cursor:pointer; line-height:1.2; text-decoration:none;
}
.tdt-app .tdt-export-btn:hover{ filter:brightness(1.08); }
.tdt-app .tdt-export-btn:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

/* Responsive behaviour lives in shared_tool_responsive.css, which build.py
   appends AFTER each tool's _enhance.css. It has to load last: the enhance
   files set field heights and borders unconditionally, so a media query
   placed before them loses on source order even though it is more specific
   about when it applies. */

/* ==========================================================================
   SHARED TOOL RESPONSIVE — appended LAST, after every tool's _enhance.css.

   Why last, and not merged into shared_tool_layout.css: the enhance files
   set things like `.form-group input{ min-height:40px; font-size:13px }`
   with no media query. A breakpoint rule of equal specificity placed before
   them loses on source order, so the phone sizing silently did nothing —
   measured 20 fields under 44px and a 13px font on a 390px viewport even
   though the rules existed.

   Everything here is a floor, not a redesign: a tool may set whatever it
   likes for desktop, but below these widths the ergonomics win.
   ========================================================================== */

/* --------------------------------------------------------------- tablet -- */
@media(max-width:920px){
  /* The collapse itself. One breakpoint for all five, so nothing is stacked
     on a screen where its neighbour is still side by side. !important
     because the base rule it overrides is itself !important — it has to be,
     to beat the tools' own inline-authored layouts. */
  .tdt-app .app,
  .tdt-app .gg-container{
    grid-template-columns:minmax(0,1fr) !important;
  }
  .tdt-app #invoice-tool{
    grid-template-columns:minmax(0,1fr) !important;
  }

  /* Stacked: the rail is now a full-width band, so its right edge would be a
     stray vertical line down the middle of nothing. */
  .tdt-app .app > .sidebar,
  .tdt-app .sidebar{
    border-right:none !important;
    border-bottom:1px solid var(--line) !important;
    max-height:none !important;
    overflow:visible !important;
  }
  .tdt-app .app > .main-panel{ min-height:0 !important; }
}

/* ---------------------------------------------------------------- phone -- */
@media(max-width:640px){
  /* 44px is the tap-target floor; 16px is the point below which iOS Safari
     zooms the whole page when a field is focused, which then leaves the user
     scrolled sideways on a layout that was fine. */
  .tdt-app input:not([type="color"]):not([type="range"]):not([type="checkbox"]):not([type="radio"]),
  .tdt-app select,
  .tdt-app textarea{
    min-height:44px !important;
    font-size:16px !important;
  }

  /* Dense in-table inputs are the exception: forcing 16px there would blow
     the column widths apart. They stay compact but keep the tap height. */
  .tdt-app table input{
    font-size:14px !important;
    min-height:40px !important;
  }

  /* Wide content scrolls inside its own box. The page itself must never
     scroll sideways. */
  .tdt-app .table-scroll,
  .tdt-app #items-table{
    max-width:100%;
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
  }

  /* Panels get their padding back down to something proportional to a
     360-400px screen rather than a desktop rail. */
  .tdt-app .sidebar,
  .tdt-app .main-panel{ padding:var(--s-4) !important; }
}
TDT_COLOR_WHEEL_CSS
,
			'html' => <<<'TDT_COLOR_WHEEL_HTML'
<div class="app">
<aside class="sidebar">
  <div class="sidebar-header">
    <p>Pick a base color, apply a harmony rule, and generate a balanced palette instantly.</p>
  </div>
  <div class="tabs">
    <div class="tab active" data-tab="wheel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/></svg> Wheel</div>
    <div class="tab" data-tab="values"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h10"/></svg> Values</div>
    <div class="tab" data-tab="preview"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg> Preview</div>
    <div class="tab" data-tab="export"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg> Export</div>
  </div>
  <div class="tab-content" id="tab-wheel">
    <div class="panel-section">
      <div class="panel-label">Base Color</div>
      <div class="color-values">
        <div class="color-row"><span class="label">HEX</span><input class="value hex-edit-input" id="hexVal" type="text" value="#6c5ce7" spellcheck="false" autocomplete="off" maxlength="7" title="Type a hex code and press Enter"><button class="copy-btn" onclick="copyText(document.getElementById('hexVal').value)" title="Copy HEX">&#x2398;</button></div>
        <div class="color-row"><span class="label">RGB</span><span class="value" id="rgbVal" onclick="copyText(this.textContent)">108, 92, 231</span><button class="copy-btn" onclick="copyText(document.getElementById('rgbVal').textContent)" title="Copy RGB">&#x2398;</button></div>
        <div class="color-row"><span class="label">HSL</span><span class="value" id="hslVal" onclick="copyText(this.textContent)">262, 75%, 64%</span><button class="copy-btn" onclick="copyText(document.getElementById('hslVal').textContent)" title="Copy HSL">&#x2398;</button></div>
      </div>
    </div>
    <div class="panel-section">
      <div class="slider-group"><label><span>Hue</span><span id="hueVal">262</span>&deg;</label><input type="range" id="hueSlider" min="0" max="360" value="262"></div>
      <div class="slider-group"><label><span>Saturation</span><span id="satVal">75</span>%</label><input type="range" id="satSlider" min="0" max="100" value="75"></div>
      <div class="slider-group"><label><span>Lightness</span><span id="lightVal">64</span>%</label><input type="range" id="lightSlider" min="5" max="95" value="64"></div>
    </div>
    <div class="panel-section">
      <div class="panel-label">Color Blindness Simulation</div>
      <div class="cb-row">
        <button class="cb-chip active" data-cb="none">Normal</button>
        <button class="cb-chip" data-cb="protanopia">Protanopia</button>
        <button class="cb-chip" data-cb="deuteranopia">Deuteranopia</button>
        <button class="cb-chip" data-cb="tritanopia">Tritanopia</button>
        <button class="cb-chip" data-cb="achromatopsia">Mono</button>
      </div>
    </div>
    <div class="panel-section">
      <div class="panel-label">Recent Palettes <button class="btn-outline" onclick="clearHistory()" style="float:right;padding:2px 8px;font-size:10px">Clear</button></div>
      <div id="historyList"></div>
    </div>
  </div>
  <div class="tab-content" id="tab-values" style="display:none">
    <div class="panel-section" id="allColorValues"></div>
  </div>
  <div class="tab-content" id="tab-preview" style="display:none">
    <div class="preview-section" id="previewSection"></div>
  </div>
  <div class="tab-content" id="tab-export" style="display:none">
    <div class="panel-section" id="exportSection"></div>
  </div>
</aside>
<main class="main-panel">
  <div class="tdt-canvas-header">
    <span class="tdt-canvas-header__title">Wheel</span>
    <div class="tdt-canvas-header__actions">
      <button class="tdt-export-btn" id="tdtWheelExportBtn" type="button">Export</button>
    </div>
  </div>
  <div class="wheel-panel">
    <div class="wheel-container">
      <svg id="colorWheel" viewBox="0 0 320 320"></svg>
      <div class="wheel-center" id="wheelCenter">#6C5CE7</div>
    </div>
  </div>
  <div class="harmony-bar" id="harmonyBar">
    <button class="harmony-btn" data-harmony="analogous">Analogous</button>
    <button class="harmony-btn" data-harmony="monochromatic">Monochromatic</button>
    <button class="harmony-btn" data-harmony="triadic">Triadic</button>
    <button class="harmony-btn" data-harmony="tetradic">Tetradic</button>
    <button class="harmony-btn" data-harmony="complementary">Complementary</button>
    <button class="harmony-btn active" data-harmony="compound">Compound</button>
    <button class="harmony-btn" data-harmony="split">Split Comp.</button>
    <button class="tool-btn" id="randomBtn" title="Random palette (Space)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 18h1.4c1.3 0 2.5-.6 3.3-1.7l6.1-8.6c.7-1.1 2-1.7 3.3-1.7H22M18 2l4 4-4 4M2 6h1.9c1.5 0 2.9.9 3.6 2.2M22 18l-4 4-4-4h4.3c1.3 0 2.5-.6 3.3-1.7"/></svg> Random</button>
    <button class="tool-btn" id="undoBtn" title="Undo (Ctrl+Z)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10h10a5 5 0 015 5v0a5 5 0 01-5 5H3"/><path d="M3 10l4-4M3 10l4 4"/></svg></button>
    <button class="tool-btn" id="redoBtn" title="Redo (Ctrl+Y)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10H11a5 5 0 00-5 5v0a5 5 0 005 5h10"/><path d="M21 10l-4-4M21 10l-4 4"/></svg></button>
  </div>
  <div class="palette-strip" id="paletteStrip"></div>
</main>
</div>
<div class="modal-overlay" id="exportModal"><div class="modal"><button class="modal-close" onclick="closeModal()">&times;</button><h2>Export Palette</h2><div id="exportContent"></div></div></div>
<div class="toast" id="toast"></div>
TDT_COLOR_WHEEL_HTML
,
			'js' => <<<'TDT_COLOR_WHEEL_JS'
/* Clipboard.
   All three tools call navigator.clipboard.writeText(...) with no .catch(),
   which fails silently. tdtCopy adds three things that matter:

     1. A real fallback. The async API rejects for ordinary reasons — an
        unfocused document, a permissions policy, an insecure context.
     2. Honest reporting. The tools call .then(() => showToast('Copied!')),
        so a shim that merely resolves(false) still claims success. When both
        methods fail this rejects, so the toast does not lie.
     3. A last resort that always works: select the text so the visitor can
        press the shortcut themselves, and say so. */
function tdtCopy(text){
  text = String(text == null ? '' : text);

  function legacy(){
    try{
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly','');
      ta.style.cssText = 'position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var ok = document.execCommand('copy');
      document.body.removeChild(ta);
      return ok;
    }catch(e){ return false; }
  }

  /* An unfocused document is the most common reason writeText rejects. */
  try{ window.focus(); }catch(e){}

  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text)
      .then(function(){ return true; })
      .catch(function(){
        if (legacy()) { return true; }
        return Promise.reject(new Error('clipboard unavailable'));
      });
  }
  if (legacy()) { return Promise.resolve(true); }
  return Promise.reject(new Error('clipboard unavailable'));
}

/* When a copy genuinely cannot happen, select the source text so the visitor
   can copy it by hand, and tell them — rather than showing a success toast
   for something that did not occur. */
window.addEventListener('DOMContentLoaded', function(){
  var app = document.querySelector('.tdt-app');
  if (!app) { return; }
  app.addEventListener('click', function(e){
    var btn = e.target.closest('button');
    if (!btn) { return; }
    var label = (btn.textContent || '').toLowerCase();
    if (label.indexOf('copy') === -1) { return; }
    setTimeout(function(){
      if (!window.__tdtCopyFailed) { return; }
      window.__tdtCopyFailed = false;
      var out = app.querySelector('#ggCssOutput, .gg-export-box, pre, code');
      if (!out) { return; }
      try{
        var r = document.createRange();
        r.selectNodeContents(out);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(r);
      }catch(err){}
    }, 60);
  }, true);
});

/* A detached <a download> click is unreliable in Chrome and a no-op in
   Firefox. The element has to be in the document. */
function tdtDownload(href, filename){
  var a=document.createElement('a');
  a.href=href; a.download=filename; a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){ if(a.parentNode){ a.parentNode.removeChild(a); } }, 0);
}


const html=document.documentElement;

const CM={
  hexToRgb(h){h=h.replace('#','');if(h.length===3)h=h[0]+h[0]+h[1]+h[1]+h[2]+h[2];const n=parseInt(h,16);return{r:(n>>16)&255,g:(n>>8)&255,b:n&255}},
  rgbToHex(r,g,b){return'#'+[r,g,b].map(x=>Math.round(x).toString(16).padStart(2,'0')).join('')},
  rgbToHsl(r,g,b){r/=255;g/=255;b/=255;const max=Math.max(r,g,b),min=Math.min(r,g,b);let h,s,l=(max+min)/2;if(max===min){h=s=0}else{const d=max-min;s=l>.5?d/(2-max-min):d/(max+min);switch(max){case r:h=((g-b)/d+(g<b?6:0))/6;break;case g:h=((b-r)/d+2)/6;break;case b:h=((r-g)/d+4)/6;break}}return{h:Math.round(h*360),s:Math.round(s*100),l:Math.round(l*100)}},
  hslToRgb(h,s,l){h/=360;s/=100;l/=100;let r,g,b;if(s===0){r=g=b=l}else{const q=l<.5?l*(1+s):l+s-l*s,p=2*l-q;const hue=(p,q,t)=>{if(t<0)t++;if(t>1)t--;if(t<1/6)return p+(q-p)*6*t;if(t<.5)return q;if(t<2/3)return p+(q-p)*(2/3-t)*6;return p};r=hue(p,q,h+1/3);g=hue(p,q,h);b=hue(p,q,h-1/3)}return{r:Math.round(r*255),g:Math.round(g*255),b:Math.round(b*255)}},
  hslToHex(h,s,l){const{r,g,b}=this.hslToRgb(h,s,l);return this.rgbToHex(r,g,b)},
  hexToHsl(hex){const{r,g,b}=this.hexToRgb(hex);return this.rgbToHsl(r,g,b)},
  luminance(r,g,b){const a=[r,g,b].map(v=>{v/=255;return v<=.03928?v/12.92:Math.pow((v+.055)/1.055,2.4)});return.2126*a[0]+.7152*a[1]+.0722*a[2]},
  contrastRatio(h1,h2){const c1=this.hexToRgb(h1),c2=this.hexToRgb(h2);const l1=this.luminance(c1.r,c1.g,c1.b),l2=this.luminance(c2.r,c2.g,c2.b);return(Math.max(l1,l2)+.05)/(Math.min(l1,l2)+.05)},
  getContrastColor(hex){const{r,g,b}=this.hexToRgb(hex);return this.luminance(r,g,b)>.179?'#000000':'#ffffff'},
  randomHex(){return'#'+Math.floor(Math.random()*16777215).toString(16).padStart(6,'0')}
};

const CB_MATRICES={none:[[1,0,0],[0,1,0],[0,0,1]],protanopia:[[.567,.433,0],[.558,.442,0],[0,.242,.758]],deuteranopia:[[.625,.375,0],[.7,.3,0],[0,.3,.7]],tritanopia:[[.95,.05,0],[0,.433,.567],[0,.475,.525]],achromatopsia:[[.299,.587,.114],[.299,.587,.114],[.299,.587,.114]]};
function simulateCB(hex,type){const m=CB_MATRICES[type]||CB_MATRICES.none;const{r,g,b}=CM.hexToRgb(hex);return CM.rgbToHex(Math.round(m[0][0]*r+m[0][1]*g+m[0][2]*b),Math.round(m[1][0]*r+m[1][1]*g+m[1][2]*b),Math.round(m[2][0]*r+m[2][1]*g+m[2][2]*b))}

const HarmonyEngine={
  getPositions(type,h){
    switch(type){
      case'analogous':return[h,(h+30)%360,(h-30+360)%360,(h+60)%360,(h-60+360)%360];
      case'monochromatic':return[h,h,h,h,h];
      case'triadic':return[h,(h+120)%360,(h+240)%360,(h+60)%360,(h+180)%360];
      case'tetradic':return[h,(h+90)%360,(h+180)%360,(h+270)%360,(h+45)%360];
      case'complementary':return[h,(h+180)%360,(h+15)%360,(h+195)%360,(h+345)%360];
      case'compound':return[h,(h+150)%360,(h+210)%360,(h+30)%360,(h+330)%360];
      case'split':return[h,(h+150)%360,(h+210)%360,(h+60)%360,(h+300)%360];
      default:return[h,(h+72)%360,(h+144)%360,(h+216)%360,(h+288)%360]
    }
  },
  generatePalette(type,hue,sat,light){
    return this.getPositions(type,hue).map((h,i)=>{
      const s=type==='monochromatic'?Math.max(10,sat-15+i*7):sat;
      const l=type==='monochromatic'?Math.max(15,Math.min(90,light-20+i*10)):light;
      return CM.hslToHex(h,s,l);
    });
  }
};

const state={
  palette:[],
  harmony:'compound',
  baseHue:262,
  baseSat:75,
  baseLight:64,
  undoStack:[],
  redoStack:[],
  cbMode:'none',
  history:JSON.parse(localStorage.getItem('cwHistory')||'[]')
};

function saveState(){state.undoStack.push(JSON.parse(JSON.stringify({palette:state.palette,hue:state.baseHue,sat:state.baseSat,light:state.baseLight,harmony:state.harmony})));if(state.undoStack.length>50)state.undoStack.shift();state.redoStack=[]}
function undo(){if(!state.undoStack.length)return;state.redoStack.push(JSON.parse(JSON.stringify({palette:state.palette,hue:state.baseHue,sat:state.baseSat,light:state.baseLight,harmony:state.harmony})));const s=state.undoStack.pop();state.palette=s.palette;state.baseHue=s.hue;state.baseSat=s.sat;state.baseLight=s.light;state.harmony=s.harmony;updateUI()}
function redo(){if(!state.redoStack.length)return;state.undoStack.push(JSON.parse(JSON.stringify({palette:state.palette,hue:state.baseHue,sat:state.baseSat,light:state.baseLight,harmony:state.harmony})));const s=state.redoStack.pop();state.palette=s.palette;state.baseHue=s.hue;state.baseSat=s.sat;state.baseLight=s.light;state.harmony=s.harmony;updateUI()}

function generatePalette(){
  const colors=HarmonyEngine.generatePalette(state.harmony,state.baseHue,state.baseSat,state.baseLight);
  state.palette=colors.map(c=>({hex:c}));
  updateAll();
  addToHistory();
}
function updateUI(){
  updateSliders();
  updateColorValues();
  drawWheel();
  renderStrip();
  renderAllColorValues();
  renderPreview();
  renderExport();
}
function updateAll(){updateUI()}

function updateSliders(){
  document.getElementById('hueSlider').value=state.baseHue;
  document.getElementById('satSlider').value=state.baseSat;
  document.getElementById('lightSlider').value=state.baseLight;
  document.getElementById('hueVal').textContent=state.baseHue;
  document.getElementById('satVal').textContent=state.baseSat;
  document.getElementById('lightVal').textContent=state.baseLight;
}
function updateColorValues(){
  const hex=CM.hslToHex(state.baseHue,state.baseSat,state.baseLight);
  const{r,g,b}=CM.hexToRgb(hex);
  document.getElementById('hexVal').value=hex.toUpperCase();
  document.getElementById('rgbVal').textContent=`${r}, ${g}, ${b}`;
  document.getElementById('hslVal').textContent=`${state.baseHue}, ${state.baseSat}%, ${state.baseLight}%`;
  document.getElementById('wheelCenter').textContent=hex.toUpperCase();
  document.getElementById('wheelCenter').style.color=CM.getContrastColor(hex);
}

/* Color Wheel Drawing */
function drawWheel(){
  const svg=document.getElementById('colorWheel');
  const cx=160,cy=160,r=140;
  let html='';
  for(let a=0;a<360;a+=1){
    const rad1=(a-.5)*Math.PI/180,rad2=(a+.5)*Math.PI/180;
    html+=`<path d="M${cx},${cy} L${cx+r*Math.cos(rad1)},${cy+r*Math.sin(rad1)} A${r},${r} 0 0,1 ${cx+r*Math.cos(rad2)},${cy+r*Math.sin(rad2)} Z" fill="${CM.hslToHex(a,100,50)}"/>`;
  }
  html+=`<defs><radialGradient id="w"><stop offset="0%" stop-color="white" stop-opacity=".92"/><stop offset="65%" stop-color="white" stop-opacity="0"/></radialGradient></defs>`;
  html+=`<circle cx="${cx}" cy="${cy}" r="${r}" fill="url(#w)"/>`;

  const positions=HarmonyEngine.getPositions(state.harmony,state.baseHue);
  const counts=[5,5,3,4,2,5,3];
  const uniqueHues=[...new Set(positions)];
  
  positions.forEach((h,i)=>{
    const rad=h*Math.PI/180;
    const nodeR=i===0?r*.82:r*.72;
    const nx=cx+nodeR*Math.cos(rad),ny=cy+nodeR*Math.sin(rad);
    const color=CM.hslToHex(h,state.baseSat,state.baseLight);
    const sz=i===0?16:12;
    html+=`<line x1="${cx}" y1="${cy}" x2="${nx}" y2="${ny}" stroke="rgba(128,128,128,.25)" stroke-width="1"/>`;
    html+=`<circle cx="${nx}" cy="${ny}" r="${sz}" fill="${color}" stroke="var(--paper)" stroke-width="2.5" class="wheel-node" data-index="${i}" style="filter:drop-shadow(0 1px 3px rgba(0,0,0,.3))"/>`;
    if(i===0) html+=`<circle cx="${nx}" cy="${ny}" r="${sz+5}" fill="none" stroke="var(--paper)" stroke-width="1.5" opacity=".5"/>`;
  });
  svg.innerHTML=html;

  svg.querySelectorAll('.wheel-node').forEach(n=>{
    n.addEventListener('mousedown',startDrag);
    n.addEventListener('touchstart',startDrag,{passive:false});
  });
}

let dragging=false,dragIndex=-1;
function startDrag(e){e.preventDefault();dragging=true;dragIndex=parseInt(e.target.dataset.index);document.addEventListener('mousemove',onDrag);document.addEventListener('mouseup',stopDrag);document.addEventListener('touchmove',onDrag,{passive:false});document.addEventListener('touchend',stopDrag)}
function onDrag(e){if(!dragging)return;e.preventDefault();const svg=document.getElementById('colorWheel');const rect=svg.getBoundingClientRect();const px=e.touches?e.touches[0].clientX:e.clientX;const py=e.touches?e.touches[0].clientY:e.clientY;const cx=rect.left+rect.width/2;const cy=rect.top+rect.height/2;let angle=Math.atan2(py-cy,px-cx)*180/Math.PI;if(angle<0)angle+=360;state.baseHue=Math.round(angle)%360;generatePalette()}
function stopDrag(){dragging=false;dragIndex=-1;document.removeEventListener('mousemove',onDrag);document.removeEventListener('mouseup',stopDrag);document.removeEventListener('touchmove',onDrag);document.removeEventListener('touchend',stopDrag)}

document.getElementById('colorWheel').addEventListener('click',e=>{
  if(e.target.classList.contains('wheel-node'))return;
  const rect=e.currentTarget.getBoundingClientRect();
  const cx=rect.left+rect.width/2;const cy=rect.top+rect.height/2;
  let angle=Math.atan2(e.clientY-cy,e.clientX-cx)*180/Math.PI;
  if(angle<0)angle+=360;
  state.baseHue=Math.round(angle)%360;
  generatePalette();
});

/* Palette Strip */
function renderStrip(){
  const strip=document.getElementById('paletteStrip');
  strip.innerHTML=state.palette.map((s,i)=>{
    const displayHex=state.cbMode!=='none'?simulateCB(s.hex,state.cbMode):s.hex;
    const c=CM.getContrastColor(displayHex);
    return`<div class="strip-color" style="background:${displayHex};color:${c}" onclick="copyText('${s.hex.toUpperCase()}')"><span class="strip-label">${s.hex.toUpperCase()}</span></div>`;
  }).join('');
}

/* All Color Values Tab */
function renderAllColorValues(){
  const el=document.getElementById('allColorValues');
  el.innerHTML=`<div class="panel-label">All Palette Colors</div>`+state.palette.map((s,i)=>{
    const{r,g,b}=CM.hexToRgb(s.hex);const{h,s:sl,l}=CM.hexToHsl(s.hex);
    return`<div style="margin-bottom:var(--s-3)"><div style="display:flex;align-items:center;gap:var(--s-2);margin-bottom:var(--s-2)"><div style="width:32px;height:32px;border-radius:var(--r-sm);background:${s.hex};flex-shrink:0;border:1px solid var(--line)"></div><span style="font-size:var(--fs-sm);font-weight:var(--fw-semi)">Color ${i+1}</span></div>
    <div class="color-row"><span class="label">HEX</span><span class="value" onclick="copyText('${s.hex.toUpperCase()}')">${s.hex.toUpperCase()}</span><button class="copy-btn" onclick="copyText('${s.hex.toUpperCase()}')">&#x2398;</button></div>
    <div class="color-row"><span class="label">RGB</span><span class="value" onclick="copyText('rgb(${r}, ${g}, ${b})')">${r}, ${g}, ${b}</span><button class="copy-btn" onclick="copyText('rgb(${r}, ${g}, ${b})')">&#x2398;</button></div>
    <div class="color-row"><span class="label">HSL</span><span class="value" onclick="copyText('hsl(${h}, ${sl}%, ${l}%)')">${h}, ${sl}%, ${l}%</span><button class="copy-btn" onclick="copyText('hsl(${h}, ${sl}%, ${l}%)')">&#x2398;</button></div>
    <div class="color-row"><span class="label">CSS</span><span class="value" onclick="copyText('--color-${i+1}: ${s.hex};')">--color-${i+1}: ${s.hex};</span><button class="copy-btn" onclick="copyText('--color-${i+1}: ${s.hex};')">&#x2398;</button></div>
    </div>`;
  }).join('');
}

/* Preview Tab */
function renderPreview(){
  const el=document.getElementById('previewSection');
  if(state.palette.length<2)return;
  const c=state.palette;
  el.innerHTML=`
    <div class="panel-label">Hero Section Preview</div>
    <div class="preview-card">
      <div class="preview-hero" style="background:${c[0].hex};color:${CM.getContrastColor(c[0].hex)}">
        <h3>Your Headline Here</h3>
        <p>This is a preview of how your palette looks in a hero section with text and a call-to-action button.</p>
        <button class="preview-btn" style="background:${c[1].hex};color:${CM.getContrastColor(c[1].hex)}">Get Started</button>
      </div>
    </div>
    <div class="panel-label" style="margin-top:var(--s-4)">Card Preview</div>
    <div class="preview-card">
      <div style="background:${c[2]?.hex||c[0].hex};padding:var(--s-5);color:${CM.getContrastColor(c[2]?.hex||c[0].hex)}">
        <div style="font-size:var(--fs-2xs);opacity:.7;text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2)">Category</div>
        <div style="font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-2)">Card Title</div>
        <div style="font-size:var(--fs-sm);opacity:.8;line-height:var(--lh-body)">A brief description using your third palette color as the background.</div>
      </div>
    </div>
    <div class="panel-label" style="margin-top:var(--s-4)">Button Row</div>
    <div style="display:flex;gap:var(--s-2);flex-wrap:wrap;margin-top:var(--s-2)">
      ${c.map((s,i)=>`<button style="background:${s.hex};color:${CM.getContrastColor(s.hex)};padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);border:none;font-size:var(--fs-sm);font-weight:var(--fw-semi);cursor:pointer">Color ${i+1}</button>`).join('')}
    </div>
    <div class="panel-label" style="margin-top:var(--s-4)">Contrast Matrix</div>
    <div class="contrast-grid" style="grid-template-columns:40px repeat(${c.length},1fr)">
      <div></div>${c.map(s=>`<div style="width:100%;aspect-ratio:1;background:${s.hex};border-radius:4px"></div>`).join('')}
      ${c.map((row,ri)=>`<div style="font-size:9px;display:flex;align-items:center;color:var(--faint)">${row.hex.toUpperCase().slice(0,7)}</div>${c.map((col,ci)=>{
        const ratio=ri===ci?'—':CM.contrastRatio(row.hex,col.hex).toFixed(1);
        const pass=ri===ci?'':parseFloat(ratio)>=4.5;
        return`<div class="contrast-cell" style="background:${ri===ci?'var(--wash)':pass?'#dcfce7':'#fee2e2'};color:${ri===ci?'var(--faint)':pass?'#166534':'#991b1b'}">${ratio}${ratio!=='—'?':1':''}</div>`;
      }).join('')}`).join('')}
    </div>`;
}

/* Export Tab */
function renderExport(){
  const el=document.getElementById('exportSection');
  const cssVars=state.palette.map((s,i)=>`  --color-${i+1}: ${s.hex};`).join('\n');
  const json=JSON.stringify({colors:state.palette.map((s,i)=>{const{r,g,b}=CM.hexToRgb(s.hex);const{h,s:sl,l}=CM.hexToHsl(s.hex);return{hex:s.hex,rgb:{r,g,b},hsl:{h,s:sl,l},name:`Color ${i+1}`}})},null,2);
  const tailwind=state.palette.map((s,i)=>`'${i+1}': '${s.hex}'`).join(',\n');
  const scss=state.palette.map((s,i)=>`$color-${i+1}: ${s.hex};`).join('\n');
  el.innerHTML=`
    <div class="panel-label">CSS Variables</div>
    <div style="background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-3);font-family:var(--font-mono);font-size:var(--fs-xs);max-height:100px;overflow:auto;cursor:pointer;margin-bottom:var(--s-3)" onclick="copyText(':root {\\n${cssVars.replace(/'/g,"\\'")}\\n}')">:root {<br>${cssVars.replace(/</g,'&lt;')}<br>}</div>
    <div class="panel-label">Tailwind Config</div>
    <div style="background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-3);font-family:var(--font-mono);font-size:var(--fs-xs);max-height:100px;overflow:auto;cursor:pointer;margin-bottom:var(--s-3)" onclick="copyText('colors: {\\n${tailwind.replace(/'/g,"\\'")}\\n}')">colors: {<br>${tailwind}<br>}</div>
    <div class="panel-label">SCSS Variables</div>
    <div style="background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-3);font-family:var(--font-mono);font-size:var(--fs-xs);max-height:100px;overflow:auto;cursor:pointer;margin-bottom:var(--s-3)" onclick="copyText('${scss.replace(/'/g,"\\'")}')">${scss}</div>
    <div class="panel-label">JSON</div>
    <div style="background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-3);font-family:var(--font-mono);font-size:var(--fs-xs);max-height:120px;overflow:auto;cursor:pointer;margin-bottom:var(--s-3)" onclick="copyText('${json.replace(/'/g,"\\'")}')">${json.replace(/</g,'&lt;')}</div>
    <div style="display:flex;gap:var(--s-2);flex-wrap:wrap">
      <button class="btn-primary" onclick="exportPNG()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg> Export PNG</button>
      <button class="btn-outline" onclick="copyAllColors()">Copy All Colors</button>
    </div>`;
}

/* Copy & Toast */
function copyText(text){tdtCopy(text).then(()=>showToast(`Copied: ${text.substring(0,50)}${text.length>50?'...':''}`))}
function copyAllColors(){const all=state.palette.map(s=>s.hex.toUpperCase()).join(', ');copyText(all)}
function showToast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2000)}

/* Export PNG */
function exportPNG(){
  const canvas=document.createElement('canvas');const c=canvas.getContext('2d');
  const colors=state.palette;const name=state.harmony.charAt(0).toUpperCase()+state.harmony.slice(1)+' Palette';
  const cols=Math.min(5,colors.length),rows=Math.ceil(colors.length/cols);
  const bw=200,bh=260,labelH=60,gap=16,pad=40,headerH=70;
  canvas.width=pad*2+cols*bw+(cols-1)*gap;
  canvas.height=headerH+rows*(bh+labelH)+(rows-1)*gap+pad;
  c.fillStyle='#ffffff';c.fillRect(0,0,canvas.width,canvas.height);
  c.fillStyle='#171717';c.font='bold 24px Inter,sans-serif';c.fillText(name,pad,pad+28);
  c.font='13px Inter,sans-serif';c.fillStyle='#71717A';c.fillText(`${colors.length} colors`,pad,pad+50);
  colors.forEach((swatch,i)=>{
    const col=i%cols,row=Math.floor(i/cols);
    const x=pad+col*(bw+gap),y=headerH+pad+row*(bh+labelH+gap);
    c.fillStyle=swatch.hex;c.beginPath();c.roundRect(x,y,bw,bh,8);c.fill();
    c.fillStyle='#171717';c.font='bold 14px ui-monospace,SFMono,monospace';c.fillText(swatch.hex.toUpperCase(),x,y+bh+22);
    const{r,g,b}=CM.hexToRgb(swatch.hex);c.fillStyle='#71717A';c.font='12px ui-monospace,SFMono,monospace';c.fillText(`RGB ${r}, ${g}, ${b}`,x,y+bh+42);
  });
  tdtDownload(canvas.toDataURL('image/png'), `${name.replace(/\s+/g,'-').toLowerCase()}.png`);showToast('PNG exported!');
}

/* History */
function addToHistory(){
  const key=state.palette.map(s=>s.hex).join(',');
  if(state.history.length>0&&state.history[0].key===key)return;
  state.history.unshift({key,colors:state.palette.map(s=>s.hex),harmony:state.harmony,hue:state.baseHue});
  if(state.history.length>12)state.history.pop();
  localStorage.setItem('cwHistory',JSON.stringify(state.history));
  renderHistory();
}
function renderHistory(){
  document.getElementById('historyList').innerHTML=state.history.slice(0,8).map((h,i)=>`<div class="history-row" onclick="loadHistory(${i})">${h.colors.map(c=>`<div style="background:${c}"></div>`).join('')}</div>`).join('');
}
function loadHistory(i){
  const h=state.history[i];if(!h)return;
  saveState();
  state.palette=h.colors.map(c=>({hex:c}));
  state.harmony=h.harmony||'compound';
  state.baseHue=h.hue||CM.hexToHsl(h.colors[0]).h;
  const{h:h2,s:sl,l}=CM.hexToHsl(h.colors[0]);
  state.baseSat=sl;state.baseLight=l;
  document.querySelectorAll('.harmony-btn').forEach(b=>{b.classList.toggle('active',b.dataset.harmony===state.harmony)});
  updateAll();
}
function clearHistory(){state.history=[];localStorage.removeItem('cwHistory');renderHistory()}

/* Sliders */
['hue','sat','light'].forEach(key=>{
  document.getElementById(key+'Slider').addEventListener('input',function(){
    const v=parseInt(this.value);document.getElementById(key+'Val').textContent=v;
    if(key==='hue')state.baseHue=v;else if(key==='sat')state.baseSat=v;else state.baseLight=v;
    saveState();generatePalette();
  });
});

/* Harmony Buttons */
document.querySelectorAll('.harmony-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.querySelectorAll('.harmony-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');state.harmony=btn.dataset.harmony;
    saveState();generatePalette();
  });
});

/* Tabs */
document.querySelectorAll('.tab').forEach(tab=>{
  tab.addEventListener('click',()=>{
    document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c=>c.style.display='none');
    tab.classList.add('active');document.getElementById('tab-'+tab.dataset.tab).style.display='';
  });
});

/* Color Blindness */
document.querySelectorAll('.cb-chip').forEach(chip=>{
  chip.addEventListener('click',()=>{
    document.querySelectorAll('.cb-chip').forEach(c=>c.classList.remove('active'));
    chip.classList.add('active');state.cbMode=chip.dataset.cb;
    renderStrip();
  });
});

/* Random */
document.getElementById('randomBtn').addEventListener('click',()=>{
  state.baseHue=Math.floor(Math.random()*360);
  state.baseSat=40+Math.floor(Math.random()*50);
  state.baseLight=35+Math.floor(Math.random()*40);
  saveState();generatePalette();
});

/* Undo/Redo */
document.getElementById('undoBtn').addEventListener('click',undo);
document.getElementById('redoBtn').addEventListener('click',redo);

/* Keyboard Shortcuts */
document.addEventListener('keydown',e=>{
  if(e.target.tagName==='INPUT')return;
  if(e.key===' '){e.preventDefault();document.getElementById('randomBtn').click()}
  if((e.metaKey||e.ctrlKey)&&e.key==='z'){e.preventDefault();undo()}
  if((e.metaKey||e.ctrlKey)&&e.key==='y'){e.preventDefault();redo()}
});

/* Modal */
function closeModal(){document.querySelectorAll('.modal-overlay').forEach(m=>m.classList.remove('show'))}

/* Init */
generatePalette();renderHistory();

/* ---- Shared swatch tray integration (thedesigntools.site) ----
   Added alongside the tool's own logic, not inside it — every existing
   listener above is untouched. Two halves:

   1. Push to the tray on a COMMITTED choice, not every drag frame. Sliders
      already fire 'input' continuously for live preview; 'change' fires once
      when the pointer is released, which is the right moment to remember a
      colour. A harmony-button click and an explicit hex copy are both
      equally deliberate signals, so those push too. Registered after the
      tool's own listeners, so by the time these run, state already reflects
      the change. */
  /* Guard lives INSIDE the callback, not around the addEventListener calls.
     The shared tray script that defines window.tdtAddSwatch is emitted
     AFTER every tool's own script in the same wp_footer action, so checking
     typeof at registration time always sees it as undefined and silently
     skips wiring the listeners forever. Checking at call time, once the
     user actually interacts, is correct regardless of script order. */
  function tdtPushBase(){
    if (typeof window.tdtSaveState === 'function') {
      window.tdtSaveState('color-wheel', {
        baseHue: state.baseHue, baseSat: state.baseSat,
        baseLight: state.baseLight, harmony: state.harmony,
      });
    }
    if (typeof window.tdtAddSwatch !== 'function') { return; }
    var hex = CM.hslToHex(state.baseHue, state.baseSat, state.baseLight);
    window.tdtAddSwatch(hex);
  }
  ['hue','sat','light'].forEach(function(key){
    var el = document.getElementById(key + 'Slider');
    if (el) { el.addEventListener('change', tdtPushBase); }
  });
  document.querySelectorAll('.harmony-btn').forEach(function(btn){
    btn.addEventListener('click', tdtPushBase);
  });
  /* The hex field used to be a read-only span you could click to copy — the
     wheel and the sliders were the only way to actually pick a colour, with
     no precise entry point at all. Now editable: type a hex code, commit on
     blur/Enter, same as typing one anywhere else in the suite. Invalid text
     reverts to the current colour rather than breaking state. */
  var hexVal = document.getElementById('hexVal');
  if (hexVal) {
    hexVal.addEventListener('change', function(){
      var v = hexVal.value.trim();
      if (!/^#?[0-9a-f]{6}$/i.test(v) && !/^#?[0-9a-f]{3}$/i.test(v)) {
        hexVal.value = CM.hslToHex(state.baseHue, state.baseSat, state.baseLight).toUpperCase();
        return;
      }
      if (v[0] !== '#') { v = '#' + v; }
      if (v.length === 4) {
        v = '#' + v[1]+v[1] + v[2]+v[2] + v[3]+v[3];
      }
      window.tdtApplySwatch(v);
      tdtPushBase();
    });
  }

  /* 2. Accept an incoming colour from the tray. Converts hex to HSL and
     drives it through the tool's own committed-update path (set state, save
     history, regenerate) rather than reimplementing palette generation. */
  window.tdtApplySwatch = function(hex){
    var hsl = CM.hexToHsl(hex);
    state.baseHue = hsl.h; state.baseSat = hsl.s; state.baseLight = hsl.l;
    saveState();
    generatePalette();
  };

  /* Restore a returning visitor's base colour and harmony. The tool's own
     init already ran generatePalette() with the hardcoded HTML defaults, a
     few lines above this script block — restoring here and regenerating
     again happens synchronously, in the same tick, before the browser gets
     a chance to paint, so there is no visible flash of the default state.
     Only the base + harmony are kept; the generated palette, history and
     undo/redo stacks are already derived or separately persisted by the
     tool's own cwHistory key, so duplicating them here would be redundant. */
  (function(){
    if (typeof window.tdtLoadState !== 'function') { return; }
    var saved = window.tdtLoadState('color-wheel');
    if (!saved) { return; }
    if (typeof saved.baseHue === 'number')   { state.baseHue = saved.baseHue; }
    if (typeof saved.baseSat === 'number')   { state.baseSat = saved.baseSat; }
    if (typeof saved.baseLight === 'number') { state.baseLight = saved.baseLight; }
    if (saved.harmony) {
      state.harmony = saved.harmony;
      document.querySelectorAll('.harmony-btn').forEach(function(b){
        b.classList.toggle('active', b.dataset.harmony === saved.harmony);
      });
    }
    generatePalette();
  })();

  var tdtWheelExportBtn = document.getElementById('tdtWheelExportBtn');
  if (tdtWheelExportBtn) {
    tdtWheelExportBtn.addEventListener('click', function(){
      var exportTab = document.querySelector('.tab[data-tab="export"]');
      if (exportTab) { exportTab.click(); }
    });
  }
TDT_COLOR_WHEEL_JS
,
		),
		'contrast-checker' => array(
			'title' => 'Color Contrast Checker',
			'h1'    => 'Colour contrast checker',
			'desc'  => 'Check any colour pair against WCAG AA and AAA, for normal and large text. Live ratio, pass/fail badges and suggested fixes. Free, no signup.',
			'lede'  => 'Enter a foreground and background colour to get the exact contrast ratio and whether it clears WCAG AA and AAA. Everything runs in your browser.',
			'css' => <<<'TDT_CONTRAST_CHECKER_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{box-sizing:border-box;margin:0;padding:0}.tdt-app, .tdt-app{height:100%;font-family:var(--font-sans);background:var(--canvas);color:var(--ink);overflow:hidden}.tdt-app{display:flex}.tdt-app ::-webkit-scrollbar{width:6px}.tdt-app ::-webkit-scrollbar-track{background:transparent}.tdt-app ::-webkit-scrollbar-thumb{background:var(--line);border-radius:3px}.tdt-app button{font-family:var(--font-sans)}.tdt-app .theme-toggle{position:fixed;top:var(--s-4);right:var(--s-4);z-index:50;width:36px;height:36px;border-radius:var(--r-sm);background:var(--paper);border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s var(--ease-spring);font-size:16px}.tdt-app .theme-toggle:hover{background:var(--wash);color:var(--ink)}.tdt-app .app{display:flex;width:100%;height:100vh}.tdt-app .sidebar{width:400px;min-width:400px;height:100vh;background:var(--paper);display:flex;flex-direction:column;border-right:1px solid var(--line);overflow-y:auto;z-index:10}.tdt-app .sidebar-header{padding:var(--s-6) var(--s-5) var(--s-4)}.tdt-app .sidebar-header h1{font-family:var(--font-display);font-size:var(--fs-xl);font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-1)}.tdt-app .sidebar-header p{font-size:var(--fs-sm);color:var(--sub);line-height:var(--lh-body)}.tdt-app .main-panel{flex:1;height:100vh;display:flex;flex-direction:column;position:relative;overflow:hidden}.tdt-app .tabs{display:flex;gap:0;border-bottom:1px solid var(--line);padding:0 var(--s-5);overflow-x:auto;flex-shrink:0}.tdt-app .tab{padding:var(--s-3) var(--s-3);font-size:var(--fs-sm);font-weight:var(--fw-medium);color:var(--faint);cursor:pointer;border-bottom:2px solid transparent;transition:all .2s var(--ease-spring);display:flex;align-items:center;gap:6px;white-space:nowrap;user-select:none}.tdt-app .tab:hover{color:var(--ink-2)}.tdt-app .tab.active{color:var(--ink);border-bottom-color:var(--accent)}.tdt-app .tab svg{width:16px;height:16px}.tdt-app .panel-section{padding:var(--s-4) var(--s-5);border-bottom:1px solid var(--line)}.tdt-app .panel-label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi);display:flex;align-items:center;justify-content:space-between}.tdt-app .color-input-group{display:flex;flex-direction:column;gap:var(--s-2)}.tdt-app .color-input-row{display:flex;align-items:center;gap:var(--s-2);background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-2) var(--s-3);font-size:var(--fs-xs)}.tdt-app .color-input-row .fmt{font-weight:var(--fw-semi);color:var(--faint);width:32px;flex-shrink:0;text-transform:uppercase;font-size:10px;letter-spacing:var(--ls-caps)}.tdt-app .color-input-row input[type=text]{flex:1;background:transparent;border:none;color:var(--ink);font-family:var(--font-mono);font-size:var(--fs-sm);outline:none;min-width:0}.tdt-app .color-input-row input[type=text]::placeholder{color:var(--faint)}.tdt-app .color-input-row.is-invalid{border-color:#B42318}.tdt-app .color-input-row.is-invalid input[type=text]{color:#B42318}.tdt-app .color-preview-box{width:36px;height:36px;border-radius:var(--r-sm);border:2px solid var(--line);cursor:pointer;overflow:hidden;flex-shrink:0}.tdt-app .color-preview-box input[type=color]{width:44px;height:44px;border:none;cursor:pointer;margin:-4px}.tdt-app .swap-btn{width:36px;height:36px;border-radius:var(--r-sm);background:var(--wash);border:1px solid var(--line);color:var(--ink-2);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring);flex-shrink:0}.tdt-app .swap-btn:hover{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .swap-btn svg{width:16px;height:16px}.tdt-app .slider-group{margin-bottom:var(--s-3)}.tdt-app .slider-group label{display:flex;justify-content:space-between;font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:6px;font-weight:var(--fw-semi)}.tdt-app .slider-group input[type=range]{width:100%;-webkit-appearance:none;height:6px;border-radius:3px;background:var(--line);outline:none}.tdt-app .slider-group input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:18px;height:18px;border-radius:50%;background:var(--accent);cursor:pointer;border:3px solid var(--paper);box-shadow:0 1px 4px rgba(0,0,0,.2)}.tdt-app .ratio-display{display:flex;align-items:center;gap:var(--s-4);padding:var(--s-5);background:var(--wash);border-radius:var(--r);margin:var(--s-4) var(--s-5);border:1px solid var(--line)}.tdt-app .ratio-number{font-family:var(--font-display);font-size:42px;font-weight:var(--fw-bold);line-height:1;letter-spacing:-0.03em}.tdt-app .ratio-label{font-size:var(--fs-sm);color:var(--sub);margin-top:2px}.tdt-app .ratio-badges{display:flex;flex-direction:column;gap:var(--s-2);flex:1}.tdt-app .badge-row{display:flex;gap:var(--s-2);align-items:center}.tdt-app .badge{padding:3px 10px;border-radius:var(--r-sm);font-size:var(--fs-2xs);font-weight:var(--fw-bold);text-transform:uppercase;letter-spacing:0.04em}.tdt-app .badge-pass{background:#dcfce7;color:#166534}.tdt-app .badge-fail{background:#fee2e2;color:#991b1b}.tdt-app .badge-label{font-size:var(--fs-2xs);color:var(--faint);min-width:80px}.tdt-app .target-section{padding:var(--s-3) var(--s-5);border-bottom:1px solid var(--line);display:flex;align-items:center;gap:var(--s-3);flex-wrap:wrap}.tdt-app .target-chip{padding:4px 12px;border-radius:var(--r);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2)}.tdt-app .target-chip:hover{border-color:var(--faint)}.tdt-app .target-chip.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .preview-area{flex:1;display:flex;flex-direction:column;overflow:auto;padding:var(--s-5);gap:var(--s-4)}.tdt-app .preview-section{border-radius:var(--r);overflow:hidden;border:1px solid var(--line)}.tdt-app .preview-hero{padding:var(--s-7) var(--s-5);text-align:center}.tdt-app .preview-hero h3{font-family:var(--font-display);font-size:var(--fs-2xl);font-weight:var(--fw-bold);margin-bottom:var(--s-2)}.tdt-app .preview-hero p{font-size:var(--fs-base);opacity:.85;line-height:var(--lh-body);max-width:480px;margin:0 auto}.tdt-app .preview-btn-display{display:inline-block;padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-base);font-weight:var(--fw-semi);margin-top:var(--s-4);border:none;cursor:pointer}.tdt-app .preview-card{padding:var(--s-5)}.tdt-app .preview-card .tag{font-size:var(--fs-2xs);opacity:.6;text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2)}.tdt-app .preview-card h4{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-2)}.tdt-app .preview-card p{font-size:var(--fs-sm);opacity:.8;line-height:var(--lh-body)}.tdt-app .preview-component{padding:var(--s-4) var(--s-5);display:flex;flex-wrap:wrap;gap:var(--s-3);align-items:center}.tdt-app .preview-input{padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);font-size:var(--fs-sm);border:2px solid;outline:none;min-width:160px}.tdt-app .preview-link{font-size:var(--fs-sm);font-weight:var(--fw-semi);text-decoration:underline;text-underline-offset:3px;cursor:pointer}.tdt-app .textsize-row{display:flex;align-items:center;gap:var(--s-3);padding:var(--s-2) var(--s-5);border-bottom:1px solid var(--line)}.tdt-app .textsize-row label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi);white-space:nowrap}.tdt-app .textsize-row span{font-size:var(--fs-xs);color:var(--ink);font-weight:var(--fw-bold);min-width:32px}.tdt-app .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}.tdt-app .modal-overlay.show{display:flex}.tdt-app .modal{background:var(--paper);border-radius:var(--r-lg);padding:var(--s-7);max-width:640px;width:92%;max-height:85vh;overflow-y:auto;position:relative}.tdt-app .modal h2{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-5);letter-spacing:var(--ls-heading)}.tdt-app .modal-close{position:absolute;top:var(--s-4);right:var(--s-4);width:32px;height:32px;border-radius:var(--r-sm);background:var(--wash);border:none;color:var(--ink-2);cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring)}.tdt-app .modal-close:hover{background:var(--line)}.tdt-app .palette-pair-grid{display:grid;gap:var(--s-2)}.tdt-app .palette-pair{display:flex;align-items:center;gap:var(--s-3);padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);background:var(--wash);cursor:pointer;transition:.15s}.tdt-app .palette-pair:hover{background:var(--line-2)}.tdt-app .palette-pair .swatch{width:32px;height:32px;border-radius:var(--r-sm);border:1px solid var(--line);flex-shrink:0}.tdt-app .palette-pair .info{flex:1;font-size:var(--fs-xs)}.tdt-app .palette-pair .ratio{font-family:var(--font-mono);font-weight:var(--fw-bold);font-size:var(--fs-sm)}.tdt-app .cb-row{display:flex;gap:var(--s-2);flex-wrap:wrap}.tdt-app .cb-chip{padding:4px 10px;border-radius:var(--r);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2)}.tdt-app .cb-chip:hover{border-color:var(--faint)}.tdt-app .cb-chip.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .history-row{display:flex;gap:var(--s-2);height:32px;border-radius:var(--r-sm);overflow:hidden;cursor:pointer;margin-bottom:var(--s-2);border:1px solid transparent;transition:.15s var(--ease-spring);align-items:center}.tdt-app .history-row:hover{border-color:var(--accent)}.tdt-app .history-swatch{width:24px;height:100%;border-radius:4px;flex-shrink:0}.tdt-app .history-ratio{font-size:var(--fs-2xs);color:var(--faint);font-family:var(--font-mono);margin-left:auto}.tdt-app .toast{position:fixed;bottom:var(--s-6);left:50%;transform:translateX(-50%) translateY(100px);background:var(--ink);color:var(--paper);padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-sm);z-index:200;transition:all .3s var(--ease-spring);pointer-events:none}.tdt-app .toast.show{transform:translateX(-50%) translateY(0)}.tdt-app .btn-primary{padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);background:var(--accent);color:#fff;border:none;font-size:var(--fs-sm);font-weight:var(--fw-semi);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-primary:hover{background:var(--accent2)}.tdt-app .btn-outline{padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--ink-2);font-size:var(--fs-sm);font-weight:var(--fw-medium);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-outline:hover{background:var(--wash);color:var(--ink)}


@media(max-width:900px){.tdt-app .app{flex-direction:column;overflow:auto}.tdt-app .sidebar{width:100%;min-width:auto;height:auto;border-right:none;border-bottom:1px solid var(--line)}.tdt-app .main-panel{height:auto;min-height:60vh}.tdt-app .ratio-display{margin:var(--s-3);padding:var(--s-4)}.tdt-app .ratio-number{font-size:32px}
}

/* Tool-specific tokens the site does not define, scoped to the wrapper. */
.tdt-app{
  --accent2:#4f6fff;
  --green:var(--free);
  --red:#B42318;
  --sidebar-w:100%;
  --angle:90deg;
  --anim-speed:6s;
}
:root[data-theme="dark"] .tdt-app{
  --accent2:#9DB4FF;
  --green:#4ADE80;
  --red:#FF6B6B;
}

/* These are authored as full-viewport apps: html/body carry height:100% and
   overflow:hidden, and inner panels use 100vh. That has to be undone here, but
   the first attempt over-corrected: a fixed height plus overflow:hidden — and
   `contain:paint`, which clips as well — meant anything taller than the box was
   cut off and unreachable. Whole panels were hidden below the fold of a box
   that could not scroll.

   So the app now sizes to its content and clips nothing. min-height still
   reserves space before the JS runs, which is what keeps CLS down, but it is a
   floor rather than a ceiling.

   `isolation:isolate` gives the stacking context that keeps the tools' own
   z-index values from fighting the site header, without the clipping that
   `contain:paint` brought with it. */
.tdt-app{
  position:relative;
  isolation:isolate;
  min-height:clamp(520px, 62vh, 760px);
  height:auto;
  overflow:visible;
  contain:none;
  /* Sized to the CONTAINER, never the viewport. The old
     `min(100vw - gutters, --max)` measured against the viewport while the page
     content sits in a WordPress is-layout-constrained wrapper, so the tool and
     the text around it were different widths and their edges never lined up.
     100vw also counts the scrollbar, which is what produced the horizontal
     scroll on a page tall enough to have one. */
  width:100%;
  max-width:100%;
  margin-inline:0;
  /* Clear the sticky header when jumped to, and give the tool real air above
     it rather than sitting tight under the menu bar. */
  margin-block:var(--s-7) var(--s-8);
  scroll-margin-top:96px;
  /* A much lighter capsule. The heavy glass panel plus border plus shadow read
     as a window bolted onto the page; the tool should feel like part of it. */
  background:transparent;
  border:none;
  border-radius:0;
  box-shadow:none;
  backdrop-filter:none;
  -webkit-backdrop-filter:none;
}

/* Their 100vh panels expand to fit instead of scrolling inside a fixed box. */
.tdt-app .app,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area{
  height:auto !important;
  max-height:none !important;
  min-height:0;
  overflow:visible !important;
}
.tdt-app .app{
  width:100%;
  max-width:100%;
  align-items:stretch;
  gap:var(--s-5);
}

/* Flex and grid children default to min-width:auto, which refuses to shrink
   below their content — the usual cause of horizontal overflow in a flex
   layout. This lets every panel shrink to the available width instead of
   pushing the page sideways. */
.tdt-app .app > *,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area,
.tdt-app .gg-container,
.tdt-app .gg-container > *{
  min-width:0;
  max-width:100%;
}

/* Anything genuinely wider than the column — a code block, a wide table —
   scrolls inside its own box rather than the page. */
.tdt-app pre,
.tdt-app code,
.tdt-app .gg-export-box,
.tdt-app table{ max-width:100%; overflow-x:auto; }

/* Dialogs shipped at fixed 560-640px, which overflows a 360px phone. Cap them
   to the viewport with a gutter either side. */
.tdt-app .modal,
.tdt-app .modal-content,
.tdt-app [role="dialog"]{
  max-width:min(100% - (2 * var(--s-4)), 640px);
  box-sizing:border-box;
}

/* Canvases and SVGs should never force the layout wider than its column. */
.tdt-app canvas,
.tdt-app svg,
.tdt-app img{ max-width:100%; }

/* Air. The panels sat flush against each other inside the old box; now they
   are separate surfaces with room to breathe. */
/* ONE rule for the panel surface across all three tools. The gradient tool's
   sections are listed here rather than styled separately, so "same design
   language" is guaranteed by construction instead of by keeping two sets of
   values in sync by hand. */
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .controls-card,
.tdt-app .gg-controls-section,
.tdt-app .gg-preview-section{
  background:var(--paper);
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  box-shadow:var(--shadow);
  padding:var(--s-6);
}
.tdt-app .sidebar{ border-right:1px solid var(--line) !important; }
.tdt-app .wheel-panel{ padding:var(--s-7) var(--s-5); }

/* The wheel is the hero control and shipped at a fixed 320px.

   The first attempt used clamp(300px, 44vmin, 520px), but vmin is measured
   against the VIEWPORT, not the panel the wheel sits in — so on a normal
   window it resolved to about 300px and the wheel never grew, leaving most
   of the canvas empty above and below it.

   Sized against the panel instead: 92% of the available width, capped so it
   stays sensible on a very wide screen. aspect-ratio keeps it circular
   without needing a matching height.

   The 760px width cap doubles as a height cap (aspect-ratio 1/1), which on
   a short-but-wide viewport — 1440x900 is a common laptop size — pushed
   the bottom of the wheel ~380px below the fold. 74vh holds it to roughly
   three quarters of the visible window on screens that short, while doing
   nothing on anything taller: at 1080px height 74vh is already past 760,
   so the width-driven cap keeps winning there. */
.tdt-app .wheel-container{
  width:min(92%, 760px, 74vh) !important;
  height:auto !important;
  aspect-ratio:1 / 1;
  max-width:100%;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The wheel panel gets the leftover height, so centre the wheel in it and
   stop the padding eating the space the wheel could be using. */
.tdt-app .wheel-panel{
  padding:var(--s-4) !important;
  justify-content:center;
}

/* The palette strip was a fixed 80px, which reads as an afterthought under a
   large wheel. Taller, so the colours are actually judgeable, and the hex
   labels get room to breathe. */
.tdt-app .palette-strip{
  height:clamp(104px, 13vh, 148px) !important;
  flex-shrink:0;
}
.tdt-app .palette-strip .swatch-hex,
.tdt-app .palette-strip [class*="hex"]{
  font-size:var(--fs-xs);
  font-family:var(--font-mono);
}

/* Four tabs did not fit the rail, so "Export" was clipped. Let them shrink
   and wrap rather than overflow. */
.tdt-app .tabs{
  flex-wrap:wrap;
  overflow-x:visible;
  padding:0 var(--s-4);
}
.tdt-app .tab{
  padding:var(--s-3) var(--s-2) !important;
  white-space:nowrap;
}

/* The rails were hard 380-400px, which starved the main panel. */
.tdt-app .sidebar{
  width:clamp(320px, 30%, 420px) !important;
  min-width:0 !important;
}
.tdt-app .main-panel,
.tdt-app .preview-area{ min-width:0; }
.tdt-app--gradient-generator .preview-area{ height:min(40vh, 380px) !important; }

@media(max-width:900px){
  .tdt-app{ min-height:0; margin-block:var(--s-5) var(--s-6); }
  .tdt-app .app{ flex-direction:column; }
  .tdt-app .sidebar{ width:100% !important; }
  .tdt-app .wheel-container{
    width:min(86%, 360px) !important;
    height:auto !important;
  }
  /* 44px is the accessibility floor for touch targets. */
  .tdt-app button,
  .tdt-app .tab{ min-height:44px; }
}

/* ==========================================================================
   SHARED TOOL LAYOUT
   Appended to every tool by build.py, after the tool's own scoped CSS and
   before its per-tool _enhance.css — so it overrides the original authors'
   layout decisions, and a tool that genuinely needs to differ can still say
   so last.

   The five tools were written by different people to different assumptions.
   Measured at 1440px before this file existed:

     tool                shell   rail        canvas   container
     colour wheel        flex    365          827      1216
     contrast checker    flex    365          827      1216
     gradient            grid    341          771      1216
     CMF spec sheet      grid    320 (!)     1006      1392
     invoice             grid    684          684      1392

   Three different container widths, four different rail widths, two shell
   mechanisms, and collapse breakpoints at 900px and 1024px — so at ~1000px
   the CMF sheet was stacked while the others were still side by side. This
   normalises all of it.

   What is deliberately NOT normalised: the invoice tool stays a 50/50 split.
   Its left pane is a full form and its right pane is a document, not a
   control rail and a canvas. Forcing it into a 300px rail would be
   consistency at the cost of usability. It shares every other token.
   ========================================================================== */

.tdt-app{
  /* One rail width, fluid between a comfortable minimum and a sensible cap.
     The percentage keeps it proportional on very wide screens without ever
     letting controls dominate the canvas. */
  --tool-rail:clamp(284px, 26%, 368px);
  --tool-gap:0px;
  --tool-pad:var(--s-5);

  /* One container width, matching the site's own content column (--max) so
     the tool's edges line up with the header pill, the cross-tool nav and
     the copy below it. Two of the five were running 176px wider than
     everything else on the page. */
  width:100%;
  /* 1376px, not --max (1440) — the net width after --max's own 64px desktop
     gutter pair, same relationship as before at the old 1280/1216 pair.
     The three Elementor-built tool pages sit inside a container that
     already subtracts that gutter, so they render at 1376 no matter what
     is set here; matching the number makes this a no-op on those pages and
     keeps the two ordinary WP pages on the same edge instead of running
     wider. If --max (snippet_css_v2.php) ever changes again, this number
     has to move with it — nothing derives it automatically. */
  max-width:1376px;
  margin-inline:auto;

  /* An alias, not a duplicate. gradient_generator_enhance.css needs to point
     its own --accent at the site's --accent, but writing that directly as
     `--accent:var(--accent)` on the same selector that already redefines
     --accent is a self-reference — CSS treats it as a cycle and the whole
     chain resolves to nothing, which is exactly what was happening (see
     that file's comment). Captured here, one level up, where --accent is
     still unambiguously the site's own inherited value, so anything below
     can reach it under a name nothing else redefines. */
  --tdt-site-accent:var(--accent);
}

/* --------------------------------------------------------------- shells --
   .app covers the wheel, the contrast checker and the CMF sheet.
   minmax(0,1fr) on the canvas is load-bearing: a grid track defaults to
   min-content, so a wide table or a long unbroken string inside the canvas
   would otherwise push the whole shell past its container instead of
   scrolling inside its own box. */
.tdt-app .app{
  display:grid !important;
  grid-template-columns:var(--tool-rail) minmax(0,1fr) !important;
  flex-direction:row;
  width:100%; max-width:100%;
  height:auto; min-height:0; max-height:none;
  align-items:stretch;
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  background:var(--paper);
  overflow:hidden;
}

/* The rail: same surface and same divider in every tool. */
.tdt-app .app > .sidebar{
  width:auto; min-width:0; max-width:none;
  height:auto; max-height:none;
  background:var(--paper);
  border-right:1px solid var(--line);
  overflow:visible;
}

/* The canvas. min-height stops it collapsing shorter than the rail and
   leaving a ragged empty panel beside a tall column of controls. */
.tdt-app .app > .main-panel{
  min-width:0; width:auto;
  height:auto; max-height:none;
  min-height:520px;
  overflow:visible;
}

/* ------------------------------------------------------------- controls --
   Fields and controls inherit the site's form language rather than each
   tool's own, so a slider in the gradient tool and a slider in the wheel
   look like the same control. */
.tdt-app input[type="text"],
.tdt-app input[type="email"],
.tdt-app input[type="number"],
.tdt-app input[type="tel"],
.tdt-app input[type="date"],
.tdt-app input[type="search"],
.tdt-app select,
.tdt-app textarea{
  font-family:var(--font-sans);
  border-radius:var(--r-sm);
}

/* --------------------------------------------------------- canvas header --
   The primary export action lived in a different place in every tool: a
   sidebar tab (wheel, gradient), a row above the document (invoice), a row
   above the generated table (CMF) — and nowhere at all on the contrast
   checker, which only had per-value Copy buttons. One slot now: a header
   strip at the top of the canvas, title on the left, the export action on
   the right, same button in every tool regardless of what it triggers
   underneath. CMF and invoice already had a row roughly this shape, so
   they get this class added to their own markup rather than a new one.

   !important throughout: the gradient tool resets every descendant of its
   wrapper with `#wp-gradient-tool-wrapper * { margin:0; padding:0; }` — an
   ID selector, which outranks any number of classes regardless of source
   order. Without !important this class rendered as an unpadded, colourless
   sliver of text on that one tool while looking correct on the other four. */
.tdt-app .tdt-canvas-header{
  display:flex !important; align-items:center !important; justify-content:space-between !important;
  flex-wrap:wrap; gap:var(--s-3) !important;
  padding-bottom:var(--s-4) !important; margin-bottom:var(--s-4) !important;
  border-bottom:1px solid var(--line) !important;
}
.tdt-app .tdt-canvas-header__title{
  font-weight:var(--fw-semi); font-size:var(--fs-sm) !important; color:var(--ink) !important;
}
.tdt-app .tdt-canvas-header__actions{ display:flex !important; gap:var(--s-2) !important; flex-wrap:wrap; }
.tdt-app .tdt-export-btn{
  display:inline-flex !important; align-items:center !important; gap:6px !important;
  padding:var(--s-2) var(--s-4) !important; border-radius:var(--r-sm) !important;
  background:var(--accent) !important; color:var(--accent-ink) !important; border:1px solid transparent !important;
  font-weight:var(--fw-medium) !important; font-size:var(--fs-sm) !important; font-family:var(--font-sans);
  cursor:pointer; line-height:1.2; text-decoration:none;
}
.tdt-app .tdt-export-btn:hover{ filter:brightness(1.08); }
.tdt-app .tdt-export-btn:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

/* Responsive behaviour lives in shared_tool_responsive.css, which build.py
   appends AFTER each tool's _enhance.css. It has to load last: the enhance
   files set field heights and borders unconditionally, so a media query
   placed before them loses on source order even though it is more specific
   about when it applies. */

/* ==========================================================================
   SHARED TOOL RESPONSIVE — appended LAST, after every tool's _enhance.css.

   Why last, and not merged into shared_tool_layout.css: the enhance files
   set things like `.form-group input{ min-height:40px; font-size:13px }`
   with no media query. A breakpoint rule of equal specificity placed before
   them loses on source order, so the phone sizing silently did nothing —
   measured 20 fields under 44px and a 13px font on a 390px viewport even
   though the rules existed.

   Everything here is a floor, not a redesign: a tool may set whatever it
   likes for desktop, but below these widths the ergonomics win.
   ========================================================================== */

/* --------------------------------------------------------------- tablet -- */
@media(max-width:920px){
  /* The collapse itself. One breakpoint for all five, so nothing is stacked
     on a screen where its neighbour is still side by side. !important
     because the base rule it overrides is itself !important — it has to be,
     to beat the tools' own inline-authored layouts. */
  .tdt-app .app,
  .tdt-app .gg-container{
    grid-template-columns:minmax(0,1fr) !important;
  }
  .tdt-app #invoice-tool{
    grid-template-columns:minmax(0,1fr) !important;
  }

  /* Stacked: the rail is now a full-width band, so its right edge would be a
     stray vertical line down the middle of nothing. */
  .tdt-app .app > .sidebar,
  .tdt-app .sidebar{
    border-right:none !important;
    border-bottom:1px solid var(--line) !important;
    max-height:none !important;
    overflow:visible !important;
  }
  .tdt-app .app > .main-panel{ min-height:0 !important; }
}

/* ---------------------------------------------------------------- phone -- */
@media(max-width:640px){
  /* 44px is the tap-target floor; 16px is the point below which iOS Safari
     zooms the whole page when a field is focused, which then leaves the user
     scrolled sideways on a layout that was fine. */
  .tdt-app input:not([type="color"]):not([type="range"]):not([type="checkbox"]):not([type="radio"]),
  .tdt-app select,
  .tdt-app textarea{
    min-height:44px !important;
    font-size:16px !important;
  }

  /* Dense in-table inputs are the exception: forcing 16px there would blow
     the column widths apart. They stay compact but keep the tap height. */
  .tdt-app table input{
    font-size:14px !important;
    min-height:40px !important;
  }

  /* Wide content scrolls inside its own box. The page itself must never
     scroll sideways. */
  .tdt-app .table-scroll,
  .tdt-app #items-table{
    max-width:100%;
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
  }

  /* Panels get their padding back down to something proportional to a
     360-400px screen rather than a desktop rail. */
  .tdt-app .sidebar,
  .tdt-app .main-panel{ padding:var(--s-4) !important; }
}
TDT_CONTRAST_CHECKER_CSS
,
			'html' => <<<'TDT_CONTRAST_CHECKER_HTML'
<div class="app">
<aside class="sidebar">
  <div class="sidebar-header">
    <p>Check foreground and background contrast ratios against WCAG 2.1 accessibility guidelines.</p>
  </div>
  <div class="tabs">
    <div class="tab active" data-tab="colors"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/></svg> Colors</div>
    <div class="tab" data-tab="values"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h10"/></svg> Values</div>
    <div class="tab" data-tab="compare"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg> Compare</div>
  </div>
  <div class="tab-content" id="tab-colors">
    <div class="panel-section">
      <div class="panel-label">Foreground Color</div>
      <div class="color-input-group">
        <div class="color-input-row">
          <span class="fmt">HEX</span>
          <input type="text" id="fgHex" value="#1a1a2e" maxlength="7" spellcheck="false" placeholder="#000000">
          <div class="color-preview-box"><input type="color" id="fgPicker" value="#1a1a2e"></div>
        </div>
        <div class="slider-group"><label><span>Hue</span><span id="fgHueVal">240</span>&deg;</label><input type="range" id="fgHueSlider" min="0" max="360" value="240"></div>
        <div class="slider-group"><label><span>Saturation</span><span id="fgSatVal">64</span>%</label><input type="range" id="fgSatSlider" min="0" max="100" value="64"></div>
        <div class="slider-group"><label><span>Lightness</span><span id="fgLightVal">14</span>%</label><input type="range" id="fgLightSlider" min="0" max="100" value="14"></div>
      </div>
    </div>
    <div class="panel-section" style="display:flex;justify-content:center;padding:var(--s-2) var(--s-5)">
      <button class="swap-btn" id="swapBtn" title="Swap colors"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 16V4m0 0L3 8m4-4l4 4M17 8v12m0 0l4-4m-4 4l-4-4"/></svg></button>
    </div>
    <div class="panel-section">
      <div class="panel-label">Background Color</div>
      <div class="color-input-group">
        <div class="color-input-row">
          <span class="fmt">HEX</span>
          <input type="text" id="bgHex" value="#f0f0f0" maxlength="7" spellcheck="false" placeholder="#ffffff">
          <div class="color-preview-box"><input type="color" id="bgPicker" value="#f0f0f0"></div>
        </div>
        <div class="slider-group"><label><span>Hue</span><span id="bgHueVal">0</span>&deg;</label><input type="range" id="bgHueSlider" min="0" max="360" value="0"></div>
        <div class="slider-group"><label><span>Saturation</span><span id="bgSatVal">0</span>%</label><input type="range" id="bgSatSlider" min="0" max="100" value="0"></div>
        <div class="slider-group"><label><span>Lightness</span><span id="bgLightVal">94</span>%</label><input type="range" id="bgLightSlider" min="0" max="100" value="94"></div>
      </div>
    </div>
    <div class="panel-section">
      <div class="panel-label">Color Blindness Simulation</div>
      <div class="cb-row">
        <button class="cb-chip active" data-cb="none">Normal</button>
        <button class="cb-chip" data-cb="protanopia">Protanopia</button>
        <button class="cb-chip" data-cb="deuteranopia">Deuteranopia</button>
        <button class="cb-chip" data-cb="tritanopia">Tritanopia</button>
        <button class="cb-chip" data-cb="achromatopsia">Mono</button>
      </div>
    </div>
    <div class="panel-section">
      <div class="panel-label">Recent Pairs <button class="btn-outline" onclick="clearHistory()" style="float:right;padding:2px 8px;font-size:10px">Clear</button></div>
      <div id="historyList"></div>
    </div>
  </div>
  <div class="tab-content" id="tab-values" style="display:none">
    <div class="panel-section" id="valuesPanel"></div>
  </div>
  <div class="tab-content" id="tab-compare" style="display:none">
    <div class="panel-section">
      <div class="panel-label">Compare Entire Palette</div>
      <p style="font-size:var(--fs-xs);color:var(--sub);margin-bottom:var(--s-3)">Add colors to compare all pairs for WCAG compliance.</p>
      <div id="paletteInput" style="display:flex;flex-wrap:wrap;gap:var(--s-2);margin-bottom:var(--s-3)"></div>
      <button class="btn-outline" onclick="addPaletteColor()" style="margin-bottom:var(--s-3)">+ Add Color</button>
      <div id="palettePairs"></div>
    </div>
  </div>
</aside>
<main class="main-panel">
  <div class="tdt-canvas-header">
    <span class="tdt-canvas-header__title">Result</span>
    <div class="tdt-canvas-header__actions">
      <button class="tdt-export-btn" id="tdtContrastExportBtn" type="button">Copy Summary</button>
    </div>
  </div>
  <div class="ratio-display" id="ratioDisplay">
    <div>
      <div class="ratio-number" id="ratioNumber">12.51</div>
      <div class="ratio-label">contrast ratio</div>
    </div>
    <div class="ratio-badges">
      <div class="badge-row"><span class="badge-label">Large Text</span><span class="badge badge-pass" id="badgeAALarge">AA PASS</span><span class="badge badge-pass" id="badgeAAALarge">AAA PASS</span></div>
      <div class="badge-row"><span class="badge-label">Small Text</span><span class="badge badge-pass" id="badgeAASmall">AA PASS</span><span class="badge badge-pass" id="badgeAAASmall">AAA PASS</span></div>
      <div class="badge-row"><span class="badge-label">UI Elements</span><span class="badge badge-pass" id="badgeAAUI">AA PASS</span></div>
    </div>
  </div>
  <div class="target-section">
    <span style="font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi)">Target Ratio</span>
    <button class="target-chip" data-ratio="3">3:1</button>
    <button class="target-chip" data-ratio="4.5">4.5:1</button>
    <button class="target-chip active" data-ratio="7">7:1</button>
    <input type="number" id="customRatio" min="1" max="21" step="0.1" value="7" style="width:60px;padding:4px 8px;border:1px solid var(--line);border-radius:var(--r-sm);background:var(--wash);color:var(--ink);font-family:var(--font-mono);font-size:var(--fs-xs)">
    <span style="font-size:var(--fs-2xs);color:var(--faint)">: 1</span>
  </div>
  <div class="textsize-row">
    <label>Preview Text Size</label>
    <input type="range" id="textSizeSlider" min="12" max="48" value="16" style="flex:1">
    <span id="textSizeVal">16px</span>
  </div>
  <div class="preview-area" id="previewArea"></div>
</main>
</div>
<div class="modal-overlay" id="compareModal"><div class="modal"><button class="modal-close" onclick="closeModal()">&times;</button><h2>Compare Palette Pairs</h2><div id="compareContent"></div></div></div>
<div class="toast" id="toast"></div>
TDT_CONTRAST_CHECKER_HTML
,
			'js' => <<<'TDT_CONTRAST_CHECKER_JS'
/* Clipboard.
   All three tools call navigator.clipboard.writeText(...) with no .catch(),
   which fails silently. tdtCopy adds three things that matter:

     1. A real fallback. The async API rejects for ordinary reasons — an
        unfocused document, a permissions policy, an insecure context.
     2. Honest reporting. The tools call .then(() => showToast('Copied!')),
        so a shim that merely resolves(false) still claims success. When both
        methods fail this rejects, so the toast does not lie.
     3. A last resort that always works: select the text so the visitor can
        press the shortcut themselves, and say so. */
function tdtCopy(text){
  text = String(text == null ? '' : text);

  function legacy(){
    try{
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly','');
      ta.style.cssText = 'position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var ok = document.execCommand('copy');
      document.body.removeChild(ta);
      return ok;
    }catch(e){ return false; }
  }

  /* An unfocused document is the most common reason writeText rejects. */
  try{ window.focus(); }catch(e){}

  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text)
      .then(function(){ return true; })
      .catch(function(){
        if (legacy()) { return true; }
        return Promise.reject(new Error('clipboard unavailable'));
      });
  }
  if (legacy()) { return Promise.resolve(true); }
  return Promise.reject(new Error('clipboard unavailable'));
}

/* When a copy genuinely cannot happen, select the source text so the visitor
   can copy it by hand, and tell them — rather than showing a success toast
   for something that did not occur. */
window.addEventListener('DOMContentLoaded', function(){
  var app = document.querySelector('.tdt-app');
  if (!app) { return; }
  app.addEventListener('click', function(e){
    var btn = e.target.closest('button');
    if (!btn) { return; }
    var label = (btn.textContent || '').toLowerCase();
    if (label.indexOf('copy') === -1) { return; }
    setTimeout(function(){
      if (!window.__tdtCopyFailed) { return; }
      window.__tdtCopyFailed = false;
      var out = app.querySelector('#ggCssOutput, .gg-export-box, pre, code');
      if (!out) { return; }
      try{
        var r = document.createRange();
        r.selectNodeContents(out);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(r);
      }catch(err){}
    }, 60);
  }, true);
});

/* A detached <a download> click is unreliable in Chrome and a no-op in
   Firefox. The element has to be in the document. */
function tdtDownload(href, filename){
  var a=document.createElement('a');
  a.href=href; a.download=filename; a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){ if(a.parentNode){ a.parentNode.removeChild(a); } }, 0);
}


const html=document.documentElement;

const CM={
  hexToRgb(h){h=h.replace('#','');if(h.length===3)h=h[0]+h[0]+h[1]+h[1]+h[2]+h[2];const n=parseInt(h,16);return{r:(n>>16)&255,g:(n>>8)&255,b:n&255}},
  rgbToHex(r,g,b){return'#'+[r,g,b].map(x=>Math.round(x).toString(16).padStart(2,'0')).join('')},
  rgbToHsl(r,g,b){r/=255;g/=255;b/=255;const max=Math.max(r,g,b),min=Math.min(r,g,b);let h,s,l=(max+min)/2;if(max===min){h=s=0}else{const d=max-min;s=l>.5?d/(2-max-min):d/(max+min);switch(max){case r:h=((g-b)/d+(g<b?6:0))/6;break;case g:h=((b-r)/d+2)/6;break;case b:h=((r-g)/d+4)/6;break}}return{h:Math.round(h*360),s:Math.round(s*100),l:Math.round(l*100)}},
  hslToRgb(h,s,l){h/=360;s/=100;l/=100;let r,g,b;if(s===0){r=g=b=l}else{const q=l<.5?l*(1+s):l+s-l*s,p=2*l-q;const hue=(p,q,t)=>{if(t<0)t++;if(t>1)t--;if(t<1/6)return p+(q-p)*6*t;if(t<.5)return q;if(t<2/3)return p+(q-p)*(2/3-t)*6;return p};r=hue(p,q,h+1/3);g=hue(p,q,h);b=hue(p,q,h-1/3)}return{r:Math.round(r*255),g:Math.round(g*255),b:Math.round(b*255)}},
  hslToHex(h,s,l){const{r,g,b}=this.hslToRgb(h,s,l);return this.rgbToHex(r,g,b)},
  hexToHsl(hex){const{r,g,b}=this.hexToRgb(hex);return this.rgbToHsl(r,g,b)},
  luminance(r,g,b){const a=[r,g,b].map(v=>{v/=255;return v<=.03928?v/12.92:Math.pow((v+.055)/1.055,2.4)});return.2126*a[0]+.7152*a[1]+.0722*a[2]},
  contrastRatio(h1,h2){const c1=this.hexToRgb(h1),c2=this.hexToRgb(h2);const l1=this.luminance(c1.r,c1.g,c1.b),l2=this.luminance(c2.r,c2.g,c2.b);return(Math.max(l1,l2)+.05)/(Math.min(l1,l2)+.05)},
  getContrastColor(hex){const{r,g,b}=this.hexToRgb(hex);return this.luminance(r,g,b)>.179?'#000000':'#ffffff'},
  suggestFix(fg,bg,target){const{r:fr,g:fg2,b:fb}=this.hexToRgb(fg);const{r:br,g:gg,b:bb}=this.hexToRgb(bg);const fl=this.luminance(fr,fg2,fb);const bl=this.luminance(br,gg,bb);const ratio=(Math.max(fl,bl)+.05)/(Math.min(fl,bl)+.05);if(ratio>=target)return fg;const isFgLighter=fl>bl;for(let i=0;i<=100;i++){const step=isFgLighter?-i:i;const{h,s,l}=this.hexToHsl(fg);const newL=Math.max(0,Math.min(100,l+step));const newHex=this.hslToHex(h,s,newL);const newRgb=this.hexToRgb(newHex);const newLum=this.luminance(newRgb.r,newRgb.g,newRgb.b);const newRatio=(Math.max(newLum,bl)+.05)/(Math.min(newLum,bl)+.05);if(newRatio>=target)return newHex}return isFgLighter?'#ffffff':'#000000'}
};

const CB_MATRICES={none:[[1,0,0],[0,1,0],[0,0,1]],protanopia:[[.567,.433,0],[.558,.442,0],[0,.242,.758]],deuteranopia:[[.625,.375,0],[.7,.3,0],[0,.3,.7]],tritanopia:[[.95,.05,0],[0,.433,.567],[0,.475,.525]],achromatopsia:[[.299,.587,.114],[.299,.587,.114],[.299,.587,.114]]};
function simulateCB(hex,type){const m=CB_MATRICES[type]||CB_MATRICES.none;const{r,g,b}=CM.hexToRgb(hex);return CM.rgbToHex(Math.round(m[0][0]*r+m[0][1]*g+m[0][2]*b),Math.round(m[1][0]*r+m[1][1]*g+m[1][2]*b),Math.round(m[2][0]*r+m[2][1]*g+m[2][2]*b))}

const state={
  fg:'#1a1a2e',bg:'#f0f0f0',
  fgH:240,fgS:64,fgL:14,
  bgH:0,bgS:0,bgL:94,
  cbMode:'none',targetRatio:7,textSize:16,
  palette:['#1a1a2e','#f0f0f0','#2454FF','#e74c3c','#2ecc71','#f39c12'],
  history:JSON.parse(localStorage.getItem('ccHistory')||'[]')
};

function getFgHex(){return state.fg}
function getBgHex(){return state.bg}
function getDisplayFg(){return state.cbMode!=='none'?simulateCB(state.fg,state.cbMode):state.fg}
function getDisplayBg(){return state.cbMode!=='none'?simulateCB(state.bg,state.cbMode):state.bg}

function updateAll(){
  const ratio=CM.contrastRatio(state.fg,state.bg);
  document.getElementById('ratioNumber').textContent=ratio.toFixed(2);
  updateBadges(ratio);
  updatePreviews();
  updateValues();
  updateSliders();
}

function updateBadges(ratio){
  const aaLarge=ratio>=3;const aaaLarge=ratio>=4.5;const aaSmall=ratio>=4.5;const aaaSmall=ratio>=7;const aaUI=ratio>=3;
  setBadge('badgeAALarge',aaLarge);setBadge('badgeAAALarge',aaaLarge);
  setBadge('badgeAASmall',aaSmall);setBadge('badgeAAASmall',aaaSmall);
  setBadge('badgeAAUI',aaUI);
}
function setBadge(id,pass){const el=document.getElementById(id);el.textContent=pass?'PASS':'FAIL';el.className='badge '+(pass?'badge-pass':'badge-fail')}

function updateSliders(){
  document.getElementById('fgHueSlider').value=state.fgH;document.getElementById('fgHueVal').textContent=state.fgH;
  document.getElementById('fgSatSlider').value=state.fgS;document.getElementById('fgSatVal').textContent=state.fgS;
  document.getElementById('fgLightSlider').value=state.fgL;document.getElementById('fgLightVal').textContent=state.fgL;
  document.getElementById('bgHueSlider').value=state.bgH;document.getElementById('bgHueVal').textContent=state.bgH;
  document.getElementById('bgSatSlider').value=state.bgS;document.getElementById('bgSatVal').textContent=state.bgS;
  document.getElementById('bgLightSlider').value=state.bgL;document.getElementById('bgLightVal').textContent=state.bgL;
  document.getElementById('fgHex').value=state.fg;document.getElementById('fgPicker').value=state.fg;
  document.getElementById('bgHex').value=state.bg;document.getElementById('bgPicker').value=state.bg;
}

function updatePreviews(){
  const fg=getDisplayFg(),bg=getDisplayBg();
  const ts=state.textSize;
  const area=document.getElementById('previewArea');
  area.innerHTML=`
    <div class="preview-section" style="background:${bg};color:${fg}">
      <div class="preview-hero">
        <h3 style="font-size:${Math.max(20,ts*1.5)}px">Headline Text</h3>
        <p style="font-size:${ts}px">This is how your body text will look with the selected foreground on background colors. Good contrast ensures readability for all users.</p>
        <button class="preview-btn-display" style="background:${fg};color:${bg}">Call to Action</button>
      </div>
    </div>
    <div class="preview-section" style="background:${bg};color:${fg}">
      <div class="preview-card">
        <div class="tag">Category</div>
        <h4 style="font-size:${Math.max(18,ts*1.2)}px">Card Title</h4>
        <p style="font-size:${ts}px">A description using your selected colors. Check how this text reads at your chosen size.</p>
      </div>
    </div>
    <div class="preview-section" style="background:${bg}">
      <div class="preview-component">
        <input class="preview-input" style="background:transparent;border-color:${fg};color:${fg}" value="Input field text" readonly>
        <a class="preview-link" style="color:${fg}">Link text underlined</a>
      </div>
    </div>
    <div class="preview-section" style="background:${bg};padding:var(--s-5)">
      <div style="font-size:${ts}px;line-height:1.6;color:${fg}">
        <strong style="font-size:${Math.max(18,ts*1.1)}px">Large text (18pt+):</strong> The quick brown fox jumps over the lazy dog.<br>
        <span>Normal text (${ts}px):</span> Pack my box with five dozen liquor jugs. How vexingly quick daft zebras jump!
      </div>
    </div>`;
}

function updateValues(){
  const{r:fr,g:fg2,b:fb}=CM.hexToRgb(state.fg);const fHsl=CM.hexToHsl(state.fg);
  const{r:br,g:gg,b:bb}=CM.hexToRgb(state.bg);const bHsl=CM.hexToHsl(state.bg);
  const ratio=CM.contrastRatio(state.fg,state.bg);
  document.getElementById('valuesPanel').innerHTML=`
    <div class="panel-label">Color Values</div>
    <div style="margin-bottom:var(--s-4)">
      <div style="font-size:var(--fs-xs);font-weight:var(--fw-semi);margin-bottom:var(--s-2);display:flex;align-items:center;gap:var(--s-2)"><div style="width:16px;height:16px;border-radius:4px;background:${state.fg};border:1px solid var(--line)"></div> Foreground</div>
      <div class="color-input-row" style="margin-bottom:var(--s-1)"><span class="fmt">HEX</span><input type="text" value="${state.fg.toUpperCase()}" readonly onclick="copyText('${state.fg.toUpperCase()}')" style="cursor:pointer"><button class="btn-outline" style="padding:2px 8px;font-size:10px" onclick="copyText('${state.fg.toUpperCase()}')">Copy</button></div>
      <div class="color-input-row" style="margin-bottom:var(--s-1)"><span class="fmt">RGB</span><input type="text" value="rgb(${fr}, ${fg2}, ${fb})" readonly onclick="copyText('rgb(${fr}, ${fg2}, ${fb})')" style="cursor:pointer"><button class="btn-outline" style="padding:2px 8px;font-size:10px" onclick="copyText('rgb(${fr}, ${fg2}, ${fb})')">Copy</button></div>
      <div class="color-input-row"><span class="fmt">HSL</span><input type="text" value="hsl(${fHsl.h}, ${fHsl.s}%, ${fHsl.l}%)" readonly onclick="copyText('hsl(${fHsl.h}, ${fHsl.s}%, ${fHsl.l}%)')" style="cursor:pointer"><button class="btn-outline" style="padding:2px 8px;font-size:10px" onclick="copyText('hsl(${fHsl.h}, ${fHsl.s}%, ${fHsl.l}%)')">Copy</button></div>
    </div>
    <div style="margin-bottom:var(--s-4)">
      <div style="font-size:var(--fs-xs);font-weight:var(--fw-semi);margin-bottom:var(--s-2);display:flex;align-items:center;gap:var(--s-2)"><div style="width:16px;height:16px;border-radius:4px;background:${state.bg};border:1px solid var(--line)"></div> Background</div>
      <div class="color-input-row" style="margin-bottom:var(--s-1)"><span class="fmt">HEX</span><input type="text" value="${state.bg.toUpperCase()}" readonly onclick="copyText('${state.bg.toUpperCase()}')" style="cursor:pointer"><button class="btn-outline" style="padding:2px 8px;font-size:10px" onclick="copyText('${state.bg.toUpperCase()}')">Copy</button></div>
      <div class="color-input-row" style="margin-bottom:var(--s-1)"><span class="fmt">RGB</span><input type="text" value="rgb(${br}, ${gg}, ${bb})" readonly onclick="copyText('rgb(${br}, ${gg}, ${bb})')" style="cursor:pointer"><button class="btn-outline" style="padding:2px 8px;font-size:10px" onclick="copyText('rgb(${br}, ${gg}, ${bb})')">Copy</button></div>
      <div class="color-input-row"><span class="fmt">HSL</span><input type="text" value="hsl(${bHsl.h}, ${bHsl.s}%, ${bHsl.l}%)" readonly onclick="copyText('hsl(${bHsl.h}, ${bHsl.s}%, ${bHsl.l}%)')" style="cursor:pointer"><button class="btn-outline" style="padding:2px 8px;font-size:10px" onclick="copyText('hsl(${bHsl.h}, ${bHsl.s}%, ${bHsl.l}%)')">Copy</button></div>
    </div>
    <div class="panel-label">Suggested Accessible Foreground</div>
    <div style="display:flex;gap:var(--s-2);flex-wrap:wrap">
      ${[4.5,7].map(t=>{const fix=CM.suggestFix(state.fg,state.bg,t);return`<div style="display:flex;align-items:center;gap:var(--s-2);background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-2) var(--s-3);cursor:pointer" onclick="setFg('${fix}')"><div style="width:20px;height:20px;border-radius:4px;background:${fix};border:1px solid var(--line)"></div><span style="font-size:var(--fs-xs);font-family:var(--font-mono)">${fix.toUpperCase()}</span><span style="font-size:var(--fs-2xs);color:var(--faint)">${t}:1</span></div>`}).join('')}
    </div>`;
}

/* Palette Compare */
function renderPalettePairs(){
  const el=document.getElementById('palettePairs');
  const colors=state.palette;
  let pairs=[];
  for(let i=0;i<colors.length;i++){
    for(let j=0;j<colors.length;j++){
      if(i===j)continue;
      const ratio=CM.contrastRatio(colors[i],colors[j]);
      pairs.push({fg:colors[i],bg:colors[j],ratio,aa:ratio>=4.5,aaa:ratio>=7});
    }
  }
  pairs.sort((a,b)=>b.ratio-a.ratio);
  el.innerHTML=`<div class="palette-pair-grid">${pairs.map(p=>`
    <div class="palette-pair" onclick="setPair('${p.fg}','${p.bg}')">
      <div class="swatch" style="background:${p.bg}"><div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:${p.fg};font-size:10px;font-weight:700">Aa</div></div>
      <div class="info"><div style="font-family:var(--font-mono);font-size:10px">${p.fg.toUpperCase()} on ${p.bg.toUpperCase()}</div></div>
      <span class="badge ${p.aa?'badge-pass':'badge-fail'}" style="font-size:9px">${p.ratio.toFixed(1)}:1</span>
    </div>`).join('')}</div>`;
}
function addPaletteColor(){
  const hex=CM.randomHex();
  state.palette.push(hex);
  renderPaletteInput();renderPalettePairs();
}
function renderPaletteInput(){
  document.getElementById('paletteInput').innerHTML=state.palette.map((c,i)=>`
    <div style="display:flex;align-items:center;gap:4px;background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:2px 6px">
      <div style="width:20px;height:20px;border-radius:4px;background:${c};cursor:pointer;border:1px solid var(--line)" onclick="removePaletteColor(${i})"></div>
      <input type="text" value="${c.toUpperCase()}" style="width:70px;background:transparent;border:none;color:var(--ink);font-family:var(--font-mono);font-size:10px;outline:none" onchange="updatePaletteColor(${i},this.value)">
    </div>`).join('');
}
function removePaletteColor(i){state.palette.splice(i,1);renderPaletteInput();renderPalettePairs()}
function updatePaletteColor(i,v){if(/^#[0-9a-fA-F]{6}$/.test(v)){state.palette[i]=v;renderPalettePairs()}}
function setFg(hex){state.fg=hex;const{h,s,l}=CM.hexToHsl(hex);state.fgH=h;state.fgS=s;state.fgL=l;addToHistory();updateAll()}
function setBg(hex){state.bg=hex;const{h,s,l}=CM.hexToHsl(hex);state.bgH=h;state.bgS=s;state.bgL=l;addToHistory();updateAll()}
function setPair(fg,bg){state.fg=fg;state.bg=bg;const fh=CM.hexToHsl(fg);const bh=CM.hexToHsl(bg);state.fgH=fh.h;state.fgS=fh.s;state.fgL=fh.l;state.bgH=bh.h;state.bgS=bh.s;state.bgL=bh.l;addToHistory();updateAll()}

/* History */
function addToHistory(){
  const key=state.fg+state.bg;
  if(state.history.length>0&&state.history[0].key===key)return;
  state.history.unshift({key,fg:state.fg,bg:state.bg,ratio:CM.contrastRatio(state.fg,state.bg).toFixed(2)});
  if(state.history.length>10)state.history.pop();
  localStorage.setItem('ccHistory',JSON.stringify(state.history));
  renderHistory();
}
function renderHistory(){
  document.getElementById('historyList').innerHTML=state.history.slice(0,6).map((h,i)=>`
    <div class="history-row" onclick="setPair('${h.fg}','${h.bg}')">
      <div class="history-swatch" style="background:${h.bg}"><div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:${h.fg};font-size:9px;font-weight:700">Aa</div></div>
      <span style="font-size:var(--fs-2xs);font-family:var(--font-mono);color:var(--sub)">${h.fg.toUpperCase()} / ${h.bg.toUpperCase()}</span>
      <span class="history-ratio">${h.ratio}:1</span>
    </div>`).join('');
}
function clearHistory(){state.history=[];localStorage.removeItem('ccHistory');renderHistory()}

/* Copy & Toast */
function copyText(text){tdtCopy(text).then(()=>showToast(`Copied: ${text}`))}
function showToast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2000)}
function closeModal(){document.querySelectorAll('.modal-overlay').forEach(m=>m.classList.remove('show'))}

/* Event Listeners */
['fgHue','fgSat','fgLight','bgHue','bgSat','bgLight'].forEach(key=>{
  document.getElementById(key+'Slider').addEventListener('input',function(){
    const v=parseInt(this.value);
    if(key==='fgHue')state.fgH=v;else if(key==='fgSat')state.fgS=v;else if(key==='fgLight')state.fgL=v;
    else if(key==='bgHue')state.bgH=v;else if(key==='bgSat')state.bgS=v;else if(key==='bgLight')state.bgL=v;
    if(key.startsWith('fg'))state.fg=CM.hslToHex(state.fgH,state.fgS,state.fgL);
    else state.bg=CM.hslToHex(state.bgH,state.bgS,state.bgL);
    addToHistory();updateAll();
  });
});
/* An unrecognised hex used to fail completely silently: no error, no
   update, nothing — the field just kept whatever the user typed while the
   ratio/badges quietly stayed frozen on the last valid colour. is-invalid
   gives that a visible outcome instead of a dead end. */
document.getElementById('fgHex').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;var valid=/^#[0-9a-fA-F]{6}$/.test(v);e.target.closest('.color-input-row').classList.toggle('is-invalid',!valid);if(valid){state.fg=v;const{h,s,l}=CM.hexToHsl(v);state.fgH=h;state.fgS=s;state.fgL=l;addToHistory();updateAll()}});
document.getElementById('bgHex').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;var valid=/^#[0-9a-fA-F]{6}$/.test(v);e.target.closest('.color-input-row').classList.toggle('is-invalid',!valid);if(valid){state.bg=v;const{h,s,l}=CM.hexToHsl(v);state.bgH=h;state.bgS=s;state.bgL=l;addToHistory();updateAll()}});
document.getElementById('fgPicker').addEventListener('input',e=>{state.fg=e.target.value;const{h,s,l}=CM.hexToHsl(e.target.value);state.fgH=h;state.fgS=s;state.fgL=l;addToHistory();updateAll()});
document.getElementById('bgPicker').addEventListener('input',e=>{state.bg=e.target.value;const{h,s,l}=CM.hexToHsl(e.target.value);state.bgH=h;state.bgS=s;state.bgL=l;addToHistory();updateAll()});
document.getElementById('swapBtn').addEventListener('click',()=>{const tmp=state.fg;state.fg=state.bg;state.bg=tmp;const th=state.fgH,ts=state.fgS,tl=state.fgL;state.fgH=state.bgH;state.fgS=state.bgS;state.fgL=state.bgL;state.bgH=th;state.bgS=ts;state.bgL=tl;addToHistory();updateAll()});
document.querySelectorAll('.target-chip').forEach(chip=>{chip.addEventListener('click',()=>{document.querySelectorAll('.target-chip').forEach(c=>c.classList.remove('active'));chip.classList.add('active');state.targetRatio=parseFloat(chip.dataset.ratio);document.getElementById('customRatio').value=state.targetRatio})});
document.getElementById('customRatio').addEventListener('change',e=>{state.targetRatio=parseFloat(e.target.value)||7;document.querySelectorAll('.target-chip').forEach(c=>c.classList.remove('active'))});
document.getElementById('textSizeSlider').addEventListener('input',e=>{state.textSize=parseInt(e.target.value);document.getElementById('textSizeVal').textContent=state.textSize+'px';updatePreviews()});
document.querySelectorAll('.cb-chip').forEach(chip=>{chip.addEventListener('click',()=>{document.querySelectorAll('.cb-chip').forEach(c=>c.classList.remove('active'));chip.classList.add('active');state.cbMode=chip.dataset.cb;updateAll()})});
document.querySelectorAll('.tab').forEach(tab=>{tab.addEventListener('click',()=>{document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));document.querySelectorAll('.tab-content').forEach(c=>c.style.display='none');tab.classList.add('active');document.getElementById('tab-'+tab.dataset.tab).style.display=''})});
document.addEventListener('keydown',e=>{if(e.target.tagName==='INPUT')return;if(e.key===' '){e.preventDefault();document.getElementById('swapBtn').click()}if((e.metaKey||e.ctrlKey)&&e.key==='z'){e.preventDefault()}});

/* Init */
addToHistory();renderPaletteInput();renderPalettePairs();updateAll();

/* ---- Shared swatch tray integration (thedesigntools.site) ----
   This tool has TWO colour fields, so "which one does an incoming swatch
   apply to" needs a decision — tracked as whichever field the user focused
   last, defaulting to foreground since that is the field with initial focus
   in most reading order. Pushes to the tray on 'change' (fires once, on
   blur or on releasing the native picker), separate from the tool's own
   'input' listeners above, which fire continuously and would otherwise spam
   the tray with every keystroke and every drag frame. */
  /* Guard lives inside each callback, not around registration — see the
     matching comment in color-wheel.html for why: the shared tray script
     loads after every tool's own script in the same wp_footer action, so a
     typeof check at registration time always sees it as undefined. */
  var tdtLastSide = 'fg';
  ['fgHex','fgPicker'].forEach(function(id){
    var el = document.getElementById(id);
    if (el) { el.addEventListener('focus', function(){ tdtLastSide = 'fg'; }); }
  });
  ['bgHex','bgPicker'].forEach(function(id){
    var el = document.getElementById(id);
    if (el) { el.addEventListener('focus', function(){ tdtLastSide = 'bg'; }); }
  });
  function tdtSaveContrastState(){
    if (typeof window.tdtSaveState !== 'function') { return; }
    window.tdtSaveState('contrast-checker', {
      fg: state.fg, bg: state.bg,
      targetRatio: state.targetRatio, cbMode: state.cbMode,
    });
  }
  ['fgHex','fgPicker','bgHex','bgPicker'].forEach(function(id){
    var el = document.getElementById(id);
    if (!el) { return; }
    el.addEventListener('change', function(){
      tdtSaveContrastState();
      if (typeof window.tdtAddSwatch !== 'function') { return; }
      var hex = id.indexOf('fg') === 0 ? state.fg : state.bg;
      if (/^#[0-9a-f]{6}$/i.test(hex)) { window.tdtAddSwatch(hex); }
    });
  });
  // Additional save-only listeners for the two chip groups — these already
  // have their own click handlers doing the real work; this only adds the
  // persistence signal alongside, on the same click, without touching them.
  document.querySelectorAll('.target-chip, .cb-chip').forEach(function(chip){
    chip.addEventListener('click', tdtSaveContrastState);
  });

  window.tdtApplySwatch = function(hex){
    var target = (typeof tdtLastSide !== 'undefined' && tdtLastSide === 'bg') ? 'bg' : 'fg';
    var hsl = CM.hexToHsl(hex);
    if (target === 'bg') {
      state.bg = hex; state.bgH = hsl.h; state.bgS = hsl.s; state.bgL = hsl.l;
    } else {
      state.fg = hex; state.fgH = hsl.h; state.fgS = hsl.s; state.fgL = hsl.l;
    }
    addToHistory();
    updateAll();
  };

  /* Restore a returning visitor's comparison. Runs synchronously right after
     the tool's own init (addToHistory();renderPaletteInput();updateAll();
     a few lines above), in the same tick, before the browser paints — so
     there is no visible flash of the HTML's hardcoded default colours. */
  (function(){
    if (typeof window.tdtLoadState !== 'function') { return; }
    var saved = window.tdtLoadState('contrast-checker');
    if (!saved) { return; }
    if (saved.fg && /^#[0-9a-f]{6}$/i.test(saved.fg)) {
      var fgHsl = CM.hexToHsl(saved.fg);
      state.fg = saved.fg; state.fgH = fgHsl.h; state.fgS = fgHsl.s; state.fgL = fgHsl.l;
    }
    if (saved.bg && /^#[0-9a-f]{6}$/i.test(saved.bg)) {
      var bgHsl = CM.hexToHsl(saved.bg);
      state.bg = saved.bg; state.bgH = bgHsl.h; state.bgS = bgHsl.s; state.bgL = bgHsl.l;
    }
    if (typeof saved.targetRatio === 'number') {
      state.targetRatio = saved.targetRatio;
      document.getElementById('customRatio').value = saved.targetRatio;
      document.querySelectorAll('.target-chip').forEach(function(c){
        c.classList.toggle('active', parseFloat(c.dataset.ratio) === saved.targetRatio);
      });
    }
    if (saved.cbMode) {
      state.cbMode = saved.cbMode;
      document.querySelectorAll('.cb-chip').forEach(function(c){
        c.classList.toggle('active', c.dataset.cb === saved.cbMode);
      });
    }
    updateAll();
  })();

  var tdtContrastExportBtn = document.getElementById('tdtContrastExportBtn');
  if (tdtContrastExportBtn) {
    tdtContrastExportBtn.addEventListener('click', function(){
      var lines = [
        'Contrast check: ' + state.fg.toUpperCase() + ' on ' + state.bg.toUpperCase(),
        'Ratio: ' + document.getElementById('ratioNumber').textContent + ':1',
        'Large text: ' + document.getElementById('badgeAALarge').textContent + ' / ' + document.getElementById('badgeAAALarge').textContent,
        'Small text: ' + document.getElementById('badgeAASmall').textContent + ' / ' + document.getElementById('badgeAAASmall').textContent,
        'UI elements: ' + document.getElementById('badgeAAUI').textContent
      ];
      var text = lines.join('\n');
      if (navigator.clipboard && window.isSecureContext) {
        tdtCopy(text).then(function(){ showToast('Summary copied'); });
      } else {
        showToast('Copy not available');
      }
    });
  }
TDT_CONTRAST_CHECKER_JS
,
		),
		'gradient-generator' => array(
			'title' => 'CSS Gradient Generator',
			'h1'    => 'CSS gradient generator',
			'desc'  => 'Build linear, radial and conic CSS gradients visually and copy the code. Multiple stops, live preview, no signup.',
			'lede'  => 'Build a gradient visually, adjust the stops and angle, and copy production-ready CSS. Everything runs in your browser.',
			'css' => <<<'TDT_GRADIENT_GENERATOR_CSS'
.tdt-app #wp-gradient-tool-wrapper *{
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }.tdt-app #wp-gradient-tool-wrapper{
            --bg-primary: #0b0d12;
            --bg-secondary: #14171f;
            --bg-tertiary: #1c2029;
            --bg-elevated: #242935;
            --text-primary: #ffffff;
            --text-secondary: #8b91a3;
            --text-muted: #5c6273;
            --accent: #6366f1;
            --accent-hover: #4f46e5;
            --accent-glow: rgba(99, 102, 241, 0.4);
            --border: #2d3139;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-primary);
            color: var(--text-primary);
            padding: clamp(1rem, 3vw, 2rem);
            border-radius: var(--radius-lg);
            overflow-x: hidden;
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            background-image: radial-gradient(circle at top right, rgba(99, 102, 241, 0.08), transparent 40%),
                              radial-gradient(circle at bottom left, rgba(139, 92, 246, 0.05), transparent 40%);
        }.tdt-app #wp-gradient-tool-wrapper .gg-container{
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        @media (min-width: 900px) {.tdt-app #wp-gradient-tool-wrapper .gg-container{
                grid-template-columns: 1.2fr 1fr;
            }
        }.tdt-app #wp-gradient-tool-wrapper .gg-preview-section{
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }.tdt-app #wp-gradient-tool-wrapper .gg-preview-box{
            position: relative;
            width: 100%;
            aspect-ratio: 4/3;
            background: var(--bg-tertiary);
            border-radius: var(--radius-md);
            overflow: hidden;
            cursor: crosshair;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4), inset 0 0 0 1px rgba(255,255,255,0.05);
            min-height: 280px;
        }.tdt-app #wp-gradient-tool-wrapper .gg-gradient-layer{
            position: absolute;
            inset: 0;
            z-index: 1;
        }.tdt-app #wp-gradient-tool-wrapper .gg-noise-layer{
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
            transition: opacity 0.2s;
        }.tdt-app #wp-gradient-tool-wrapper .gg-angle-handle{
            position: absolute;
            top: 24px;
            left: 24px;
            width: 48px;
            height: 48px;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 50%;
            z-index: 3;
            cursor: grab;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s, border-color 0.2s;
        }.tdt-app #wp-gradient-tool-wrapper .gg-angle-handle:hover{
            background: rgba(255,255,255,0.2);
            border-color: rgba(255,255,255,0.4);
        }.tdt-app #wp-gradient-tool-wrapper .gg-angle-handle::after{
            content: '';
            width: 18px;
            height: 2px;
            background: white;
            border-radius: 2px;
            transform-origin: center;
            box-shadow: 0 0 5px rgba(0,0,0,0.3);
        }.tdt-app #wp-gradient-tool-wrapper .gg-angle-handle:active{
            cursor: grabbing;
            transform: scale(0.95);
        }.tdt-app #wp-gradient-tool-wrapper .gg-presets-tray{
            display: flex;
            gap: 0.75rem;
            overflow-x: auto;
            padding: 0.25rem 0.25rem 0.75rem 0.25rem;
            scrollbar-width: thin;
            scrollbar-color: var(--bg-elevated) transparent;
            scroll-snap-type: x mandatory;
        }.tdt-app #wp-gradient-tool-wrapper .gg-presets-tray::-webkit-scrollbar{ height: 6px; }.tdt-app #wp-gradient-tool-wrapper .gg-presets-tray::-webkit-scrollbar-track{ background: transparent; }.tdt-app #wp-gradient-tool-wrapper .gg-presets-tray::-webkit-scrollbar-thumb{ background-color: var(--bg-elevated); border-radius: 3px; }.tdt-app #wp-gradient-tool-wrapper .gg-preset-btn{
            flex: 0 0 auto;
            width: 52px;
            height: 52px;
            border-radius: var(--radius-sm);
            border: 2px solid transparent;
            cursor: pointer;
            transition: transform 0.2s var(--transition), border-color 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            scroll-snap-align: start;
            position: relative;
        }.tdt-app #wp-gradient-tool-wrapper .gg-preset-btn:hover{
            transform: translateY(-3px);
            border-color: rgba(255,255,255,0.3);
        }.tdt-app #wp-gradient-tool-wrapper .gg-preset-btn.active{
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--bg-primary), 0 0 12px var(--accent-glow);
        }.tdt-app #wp-gradient-tool-wrapper .gg-stops-bar{
            position: relative;
            height: 44px;
            background: var(--bg-tertiary);
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            overflow: hidden;
        }.tdt-app #wp-gradient-tool-wrapper .gg-stop-handle{
            position: absolute;
            top: 0;
            width: 20px;
            height: 100%;
            margin-left: -10px;
            background: transparent;
            cursor: ew-resize;
            z-index: 4;
            display: flex;
            justify-content: center;
            align-items: center;
        }.tdt-app #wp-gradient-tool-wrapper .gg-stop-handle::after{
            content: '';
            width: 8px;
            height: 70%;
            background: var(--c);
            border: 2px solid white;
            border-radius: 4px;
            box-shadow: 0 0 8px rgba(0,0,0,0.6);
            transition: height 0.2s;
        }.tdt-app #wp-gradient-tool-wrapper .gg-stop-handle:hover::after{ height: 90%; }.tdt-app #wp-gradient-tool-wrapper .gg-controls-section{
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }.tdt-app #wp-gradient-tool-wrapper .gg-tabs{
            display: flex;
            border-bottom: 1px solid var(--border);
            background: var(--bg-primary);
        }.tdt-app #wp-gradient-tool-wrapper .gg-tab-btn{
            flex: 1;
            background: transparent;
            border: none;
            color: var(--text-secondary);
            padding: 1.1rem 0.5rem;
            font-size: clamp(0.75rem, 2vw, 0.9rem);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            min-height: 48px;
            border-bottom: 2px solid transparent;
            display: flex;
            align-items: center;
            justify-content: center;
        }.tdt-app #wp-gradient-tool-wrapper .gg-tab-btn:hover{
            color: var(--text-primary);
        }.tdt-app #wp-gradient-tool-wrapper .gg-tab-btn.active{
            color: var(--text-primary);
            border-bottom: 2px solid var(--accent);
            background: var(--bg-secondary);
        }.tdt-app #wp-gradient-tool-wrapper .gg-tab-content{
            padding: clamp(1rem, 3vw, 1.5rem);
            display: none;
            flex-direction: column;
            gap: 1.25rem;
        }.tdt-app #wp-gradient-tool-wrapper .gg-tab-content.active{
            display: flex;
            animation: gg-fade-in 0.3s ease-out;
        }

        @keyframes gg-fade-in {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }.tdt-app #wp-gradient-tool-wrapper .gg-control-group{
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }.tdt-app #wp-gradient-tool-wrapper label{
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-secondary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }.tdt-app #wp-gradient-tool-wrapper span.gg-value-tag{
            color: var(--text-primary);
            font-weight: 700;
            background: var(--bg-elevated);
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
        }.tdt-app #wp-gradient-tool-wrapper input[type="range"]{
            -webkit-appearance: none;
            appearance: none;
            width: 100%;
            height: 8px;
            background: var(--bg-tertiary);
            border-radius: 4px;
            outline: none;
            cursor: pointer;
        }.tdt-app #wp-gradient-tool-wrapper input[type="range"]::-webkit-slider-thumb{
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            background: var(--text-primary);
            border: 4px solid var(--accent);
            border-radius: 50%;
            cursor: pointer;
            transition: transform 0.1s, box-shadow 0.2s;
            box-shadow: 0 2px 6px rgba(0,0,0,0.4);
        }.tdt-app #wp-gradient-tool-wrapper input[type="range"]::-webkit-slider-thumb:hover{
            transform: scale(1.1);
            box-shadow: 0 0 0 6px var(--accent-glow);
        }.tdt-app #wp-gradient-tool-wrapper input[type="range"]::-moz-range-thumb{
            width: 20px;
            height: 20px;
            background: var(--text-primary);
            border: 4px solid var(--accent);
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.4);
        }.tdt-app #wp-gradient-tool-wrapper select{
            width: 100%;
            padding: 0.8rem 1rem;
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            font-size: 0.95rem;
            cursor: pointer;
            min-height: 48px;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%238b91a3%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 10px;
            padding-right: 2.5rem;
        }.tdt-app #wp-gradient-tool-wrapper .gg-color-picker-wrapper{
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: var(--bg-tertiary);
            padding: 0.5rem;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            flex-wrap: wrap;
        }.tdt-app #wp-gradient-tool-wrapper input[type="color"]{
            -webkit-appearance: none;
            appearance: none;
            border: none;
            width: 44px;
            height: 44px;
            background: transparent;
            cursor: pointer;
            border-radius: var(--radius-sm);
            overflow: hidden;
        }.tdt-app #wp-gradient-tool-wrapper input[type="color"]::-webkit-color-swatch-wrapper{ padding: 0; }.tdt-app #wp-gradient-tool-wrapper input[type="color"]::-webkit-color-swatch{ border: none; border-radius: var(--radius-sm); }.tdt-app #wp-gradient-tool-wrapper input[type="color"]::-moz-color-swatch{ border: none; border-radius: var(--radius-sm); }.tdt-app #wp-gradient-tool-wrapper .gg-btn{
            background: var(--accent);
            color: white;
            border: none;
            padding: 0.85rem 1.5rem;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            min-height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 14px var(--accent-glow);
        }.tdt-app #wp-gradient-tool-wrapper .gg-btn:hover{
            background: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px var(--accent-glow);
        }.tdt-app #wp-gradient-tool-wrapper .gg-btn:active{ transform: translateY(0); }.tdt-app #wp-gradient-tool-wrapper .gg-btn-ghost{
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            color: var(--text-primary);
            box-shadow: none;
        }.tdt-app #wp-gradient-tool-wrapper .gg-btn-ghost:hover{
            background: var(--bg-elevated);
            border-color: var(--text-muted);
            box-shadow: none;
        }.tdt-app #wp-gradient-tool-wrapper .gg-btn-row{
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
        }.tdt-app #wp-gradient-tool-wrapper .gg-btn-icon{
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            padding: 0 1rem;
            min-height: 44px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            font-weight: bold;
        }.tdt-app #wp-gradient-tool-wrapper .gg-btn-icon:hover{
            color: #ef4444;
            border-color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
        }.tdt-app #wp-gradient-tool-wrapper .gg-btn-icon:disabled{
            opacity: 0.3;
            cursor: not-allowed;
        }.tdt-app #wp-gradient-tool-wrapper .gg-export-box{
            position: relative;
            background: #000;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 1.2rem;
            font-family: "SF Mono", Monaco, Menlo, monospace;
            font-size: 0.85rem;
            color: #a5d6ff;
            white-space: pre-wrap;
            word-break: break-all;
            max-height: 240px;
            overflow-y: auto;
            line-height: 1.5;
        }.tdt-app #wp-gradient-tool-wrapper .gg-toast{
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%) translateY(120px);
            background: var(--text-primary);
            color: var(--bg-primary);
            padding: 0.9rem 1.8rem;
            border-radius: var(--radius-sm);
            font-weight: 600;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            z-index: 9999;
            font-size: 0.9rem;
        }.tdt-app #wp-gradient-tool-wrapper .gg-toast.show{
            transform: translateX(-50%) translateY(0);
        }.tdt-app #wp-gradient-tool-wrapper .gg-switch{
            position: relative;
            display: inline-block;
            width: 48px;
            height: 26px;
        }.tdt-app #wp-gradient-tool-wrapper .gg-switch input{ opacity: 0; width: 0; height: 0; }.tdt-app #wp-gradient-tool-wrapper .gg-slider-toggle{
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: var(--bg-tertiary);
            transition: .3s;
            border-radius: 26px;
            border: 1px solid var(--border);
        }.tdt-app #wp-gradient-tool-wrapper .gg-slider-toggle:before{
            position: absolute;
            content: "";
            height: 18px; width: 18px;
            left: 3px; bottom: 3px;
            background-color: var(--text-secondary);
            transition: .3s;
            border-radius: 50%;
        }.tdt-app #wp-gradient-tool-wrapper input:checked + .gg-slider-toggle{ 
            background-color: var(--accent); 
            border-color: var(--accent);
        }.tdt-app #wp-gradient-tool-wrapper input:checked + .gg-slider-toggle:before{ 
            transform: translateX(22px); 
            background-color: white;
        }

        
        @media (max-width: 600px) {.tdt-app #wp-gradient-tool-wrapper .gg-presets-tray{ gap: 0.5rem; }.tdt-app #wp-gradient-tool-wrapper .gg-preset-btn{ width: 44px; height: 44px; }.tdt-app #wp-gradient-tool-wrapper .gg-preview-box{ min-height: 220px; }.tdt-app #wp-gradient-tool-wrapper .gg-tab-content{ padding: 1rem; gap: 1rem; }
        }

    
/* Tool-specific tokens the site does not define, scoped to the wrapper. */
.tdt-app{
  --accent2:#4f6fff;
  --green:var(--free);
  --red:#B42318;
  --sidebar-w:100%;
  --angle:90deg;
  --anim-speed:6s;
}
:root[data-theme="dark"] .tdt-app{
  --accent2:#9DB4FF;
  --green:#4ADE80;
  --red:#FF6B6B;
}

/* These are authored as full-viewport apps: html/body carry height:100% and
   overflow:hidden, and inner panels use 100vh. That has to be undone here, but
   the first attempt over-corrected: a fixed height plus overflow:hidden — and
   `contain:paint`, which clips as well — meant anything taller than the box was
   cut off and unreachable. Whole panels were hidden below the fold of a box
   that could not scroll.

   So the app now sizes to its content and clips nothing. min-height still
   reserves space before the JS runs, which is what keeps CLS down, but it is a
   floor rather than a ceiling.

   `isolation:isolate` gives the stacking context that keeps the tools' own
   z-index values from fighting the site header, without the clipping that
   `contain:paint` brought with it. */
.tdt-app{
  position:relative;
  isolation:isolate;
  min-height:clamp(520px, 62vh, 760px);
  height:auto;
  overflow:visible;
  contain:none;
  /* Sized to the CONTAINER, never the viewport. The old
     `min(100vw - gutters, --max)` measured against the viewport while the page
     content sits in a WordPress is-layout-constrained wrapper, so the tool and
     the text around it were different widths and their edges never lined up.
     100vw also counts the scrollbar, which is what produced the horizontal
     scroll on a page tall enough to have one. */
  width:100%;
  max-width:100%;
  margin-inline:0;
  /* Clear the sticky header when jumped to, and give the tool real air above
     it rather than sitting tight under the menu bar. */
  margin-block:var(--s-7) var(--s-8);
  scroll-margin-top:96px;
  /* A much lighter capsule. The heavy glass panel plus border plus shadow read
     as a window bolted onto the page; the tool should feel like part of it. */
  background:transparent;
  border:none;
  border-radius:0;
  box-shadow:none;
  backdrop-filter:none;
  -webkit-backdrop-filter:none;
}

/* Their 100vh panels expand to fit instead of scrolling inside a fixed box. */
.tdt-app .app,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area{
  height:auto !important;
  max-height:none !important;
  min-height:0;
  overflow:visible !important;
}
.tdt-app .app{
  width:100%;
  max-width:100%;
  align-items:stretch;
  gap:var(--s-5);
}

/* Flex and grid children default to min-width:auto, which refuses to shrink
   below their content — the usual cause of horizontal overflow in a flex
   layout. This lets every panel shrink to the available width instead of
   pushing the page sideways. */
.tdt-app .app > *,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area,
.tdt-app .gg-container,
.tdt-app .gg-container > *{
  min-width:0;
  max-width:100%;
}

/* Anything genuinely wider than the column — a code block, a wide table —
   scrolls inside its own box rather than the page. */
.tdt-app pre,
.tdt-app code,
.tdt-app .gg-export-box,
.tdt-app table{ max-width:100%; overflow-x:auto; }

/* Dialogs shipped at fixed 560-640px, which overflows a 360px phone. Cap them
   to the viewport with a gutter either side. */
.tdt-app .modal,
.tdt-app .modal-content,
.tdt-app [role="dialog"]{
  max-width:min(100% - (2 * var(--s-4)), 640px);
  box-sizing:border-box;
}

/* Canvases and SVGs should never force the layout wider than its column. */
.tdt-app canvas,
.tdt-app svg,
.tdt-app img{ max-width:100%; }

/* Air. The panels sat flush against each other inside the old box; now they
   are separate surfaces with room to breathe. */
/* ONE rule for the panel surface across all three tools. The gradient tool's
   sections are listed here rather than styled separately, so "same design
   language" is guaranteed by construction instead of by keeping two sets of
   values in sync by hand. */
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .controls-card,
.tdt-app .gg-controls-section,
.tdt-app .gg-preview-section{
  background:var(--paper);
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  box-shadow:var(--shadow);
  padding:var(--s-6);
}
.tdt-app .sidebar{ border-right:1px solid var(--line) !important; }
.tdt-app .wheel-panel{ padding:var(--s-7) var(--s-5); }

/* The wheel is the hero control and shipped at a fixed 320px.

   The first attempt used clamp(300px, 44vmin, 520px), but vmin is measured
   against the VIEWPORT, not the panel the wheel sits in — so on a normal
   window it resolved to about 300px and the wheel never grew, leaving most
   of the canvas empty above and below it.

   Sized against the panel instead: 92% of the available width, capped so it
   stays sensible on a very wide screen. aspect-ratio keeps it circular
   without needing a matching height.

   The 760px width cap doubles as a height cap (aspect-ratio 1/1), which on
   a short-but-wide viewport — 1440x900 is a common laptop size — pushed
   the bottom of the wheel ~380px below the fold. 74vh holds it to roughly
   three quarters of the visible window on screens that short, while doing
   nothing on anything taller: at 1080px height 74vh is already past 760,
   so the width-driven cap keeps winning there. */
.tdt-app .wheel-container{
  width:min(92%, 760px, 74vh) !important;
  height:auto !important;
  aspect-ratio:1 / 1;
  max-width:100%;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The wheel panel gets the leftover height, so centre the wheel in it and
   stop the padding eating the space the wheel could be using. */
.tdt-app .wheel-panel{
  padding:var(--s-4) !important;
  justify-content:center;
}

/* The palette strip was a fixed 80px, which reads as an afterthought under a
   large wheel. Taller, so the colours are actually judgeable, and the hex
   labels get room to breathe. */
.tdt-app .palette-strip{
  height:clamp(104px, 13vh, 148px) !important;
  flex-shrink:0;
}
.tdt-app .palette-strip .swatch-hex,
.tdt-app .palette-strip [class*="hex"]{
  font-size:var(--fs-xs);
  font-family:var(--font-mono);
}

/* Four tabs did not fit the rail, so "Export" was clipped. Let them shrink
   and wrap rather than overflow. */
.tdt-app .tabs{
  flex-wrap:wrap;
  overflow-x:visible;
  padding:0 var(--s-4);
}
.tdt-app .tab{
  padding:var(--s-3) var(--s-2) !important;
  white-space:nowrap;
}

/* The rails were hard 380-400px, which starved the main panel. */
.tdt-app .sidebar{
  width:clamp(320px, 30%, 420px) !important;
  min-width:0 !important;
}
.tdt-app .main-panel,
.tdt-app .preview-area{ min-width:0; }
.tdt-app--gradient-generator .preview-area{ height:min(40vh, 380px) !important; }

@media(max-width:900px){
  .tdt-app{ min-height:0; margin-block:var(--s-5) var(--s-6); }
  .tdt-app .app{ flex-direction:column; }
  .tdt-app .sidebar{ width:100% !important; }
  .tdt-app .wheel-container{
    width:min(86%, 360px) !important;
    height:auto !important;
  }
  /* 44px is the accessibility floor for touch targets. */
  .tdt-app button,
  .tdt-app .tab{ min-height:44px; }
}

/* ==========================================================================
   SHARED TOOL LAYOUT
   Appended to every tool by build.py, after the tool's own scoped CSS and
   before its per-tool _enhance.css — so it overrides the original authors'
   layout decisions, and a tool that genuinely needs to differ can still say
   so last.

   The five tools were written by different people to different assumptions.
   Measured at 1440px before this file existed:

     tool                shell   rail        canvas   container
     colour wheel        flex    365          827      1216
     contrast checker    flex    365          827      1216
     gradient            grid    341          771      1216
     CMF spec sheet      grid    320 (!)     1006      1392
     invoice             grid    684          684      1392

   Three different container widths, four different rail widths, two shell
   mechanisms, and collapse breakpoints at 900px and 1024px — so at ~1000px
   the CMF sheet was stacked while the others were still side by side. This
   normalises all of it.

   What is deliberately NOT normalised: the invoice tool stays a 50/50 split.
   Its left pane is a full form and its right pane is a document, not a
   control rail and a canvas. Forcing it into a 300px rail would be
   consistency at the cost of usability. It shares every other token.
   ========================================================================== */

.tdt-app{
  /* One rail width, fluid between a comfortable minimum and a sensible cap.
     The percentage keeps it proportional on very wide screens without ever
     letting controls dominate the canvas. */
  --tool-rail:clamp(284px, 26%, 368px);
  --tool-gap:0px;
  --tool-pad:var(--s-5);

  /* One container width, matching the site's own content column (--max) so
     the tool's edges line up with the header pill, the cross-tool nav and
     the copy below it. Two of the five were running 176px wider than
     everything else on the page. */
  width:100%;
  /* 1376px, not --max (1440) — the net width after --max's own 64px desktop
     gutter pair, same relationship as before at the old 1280/1216 pair.
     The three Elementor-built tool pages sit inside a container that
     already subtracts that gutter, so they render at 1376 no matter what
     is set here; matching the number makes this a no-op on those pages and
     keeps the two ordinary WP pages on the same edge instead of running
     wider. If --max (snippet_css_v2.php) ever changes again, this number
     has to move with it — nothing derives it automatically. */
  max-width:1376px;
  margin-inline:auto;

  /* An alias, not a duplicate. gradient_generator_enhance.css needs to point
     its own --accent at the site's --accent, but writing that directly as
     `--accent:var(--accent)` on the same selector that already redefines
     --accent is a self-reference — CSS treats it as a cycle and the whole
     chain resolves to nothing, which is exactly what was happening (see
     that file's comment). Captured here, one level up, where --accent is
     still unambiguously the site's own inherited value, so anything below
     can reach it under a name nothing else redefines. */
  --tdt-site-accent:var(--accent);
}

/* --------------------------------------------------------------- shells --
   .app covers the wheel, the contrast checker and the CMF sheet.
   minmax(0,1fr) on the canvas is load-bearing: a grid track defaults to
   min-content, so a wide table or a long unbroken string inside the canvas
   would otherwise push the whole shell past its container instead of
   scrolling inside its own box. */
.tdt-app .app{
  display:grid !important;
  grid-template-columns:var(--tool-rail) minmax(0,1fr) !important;
  flex-direction:row;
  width:100%; max-width:100%;
  height:auto; min-height:0; max-height:none;
  align-items:stretch;
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  background:var(--paper);
  overflow:hidden;
}

/* The rail: same surface and same divider in every tool. */
.tdt-app .app > .sidebar{
  width:auto; min-width:0; max-width:none;
  height:auto; max-height:none;
  background:var(--paper);
  border-right:1px solid var(--line);
  overflow:visible;
}

/* The canvas. min-height stops it collapsing shorter than the rail and
   leaving a ragged empty panel beside a tall column of controls. */
.tdt-app .app > .main-panel{
  min-width:0; width:auto;
  height:auto; max-height:none;
  min-height:520px;
  overflow:visible;
}

/* ------------------------------------------------------------- controls --
   Fields and controls inherit the site's form language rather than each
   tool's own, so a slider in the gradient tool and a slider in the wheel
   look like the same control. */
.tdt-app input[type="text"],
.tdt-app input[type="email"],
.tdt-app input[type="number"],
.tdt-app input[type="tel"],
.tdt-app input[type="date"],
.tdt-app input[type="search"],
.tdt-app select,
.tdt-app textarea{
  font-family:var(--font-sans);
  border-radius:var(--r-sm);
}

/* --------------------------------------------------------- canvas header --
   The primary export action lived in a different place in every tool: a
   sidebar tab (wheel, gradient), a row above the document (invoice), a row
   above the generated table (CMF) — and nowhere at all on the contrast
   checker, which only had per-value Copy buttons. One slot now: a header
   strip at the top of the canvas, title on the left, the export action on
   the right, same button in every tool regardless of what it triggers
   underneath. CMF and invoice already had a row roughly this shape, so
   they get this class added to their own markup rather than a new one.

   !important throughout: the gradient tool resets every descendant of its
   wrapper with `#wp-gradient-tool-wrapper * { margin:0; padding:0; }` — an
   ID selector, which outranks any number of classes regardless of source
   order. Without !important this class rendered as an unpadded, colourless
   sliver of text on that one tool while looking correct on the other four. */
.tdt-app .tdt-canvas-header{
  display:flex !important; align-items:center !important; justify-content:space-between !important;
  flex-wrap:wrap; gap:var(--s-3) !important;
  padding-bottom:var(--s-4) !important; margin-bottom:var(--s-4) !important;
  border-bottom:1px solid var(--line) !important;
}
.tdt-app .tdt-canvas-header__title{
  font-weight:var(--fw-semi); font-size:var(--fs-sm) !important; color:var(--ink) !important;
}
.tdt-app .tdt-canvas-header__actions{ display:flex !important; gap:var(--s-2) !important; flex-wrap:wrap; }
.tdt-app .tdt-export-btn{
  display:inline-flex !important; align-items:center !important; gap:6px !important;
  padding:var(--s-2) var(--s-4) !important; border-radius:var(--r-sm) !important;
  background:var(--accent) !important; color:var(--accent-ink) !important; border:1px solid transparent !important;
  font-weight:var(--fw-medium) !important; font-size:var(--fs-sm) !important; font-family:var(--font-sans);
  cursor:pointer; line-height:1.2; text-decoration:none;
}
.tdt-app .tdt-export-btn:hover{ filter:brightness(1.08); }
.tdt-app .tdt-export-btn:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

/* Responsive behaviour lives in shared_tool_responsive.css, which build.py
   appends AFTER each tool's _enhance.css. It has to load last: the enhance
   files set field heights and borders unconditionally, so a media query
   placed before them loses on source order even though it is more specific
   about when it applies. */

/* ---------------------------------------------------------------------
   Gradient generator: adopt the site's design system.

   This tool defines its own palette on #wp-gradient-tool-wrapper — a
   hard-coded dark theme (--bg-primary:#0b0d12, --accent:#6366f1 indigo)
   that ignores the site entirely, so it read as a different product
   embedded in the page and stayed dark even in light mode.

   Nothing here touches markup or behaviour. Its token vocabulary is simply
   re-pointed at ours, so it inherits the site's colours, spacing and
   light/dark automatically. Appended after its own CSS, and matching the
   same selector, so it wins on source order.
   --------------------------------------------------------------------- */
.tdt-app #wp-gradient-tool-wrapper{
  /* Surfaces */
  --bg-primary:var(--canvas);
  --bg-secondary:var(--paper);
  --bg-tertiary:var(--wash);
  --bg-elevated:var(--paper);

  /* Text — the tool's three levels map cleanly onto ours. */
  --text-primary:var(--ink);
  --text-secondary:var(--sub);
  --text-muted:var(--faint);

  /* Interactive. The tool shipped indigo #6366f1; the site's blue is the
     one that has been contrast-checked against every surface here.

     Via --tdt-site-accent (shared_tool_layout.css), not var(--accent)
     directly: this selector is the SAME one the tool's own earlier <style>
     block used to define --accent in the first place, so `--accent:
     var(--accent)` here was a self-reference. A custom property that
     depends on itself — even indirectly, even across two separate rules
     for the same selector — computes as guaranteed-invalid, which for an
     inherited property means empty for this element and everything below
     it. Confirmed live: every var(--accent) use in this tool's own CSS
     (tab underline, stop-handle focus ring, preset selection border, and
     the new .tdt-export-btn) was silently falling through to no accent at
     all, not the intended site blue. */
  --accent:var(--tdt-site-accent);
  --accent-hover:var(--tdt-site-accent);
  --accent-glow:color-mix(in srgb, var(--tdt-site-accent) 28%, transparent);

  --border:var(--line);

  /* Its radius scale already matched ours in spirit — 8/12/16 — so this is
     an alias rather than a change, but it keeps one source of truth. */
  --radius-sm:var(--r-sm);
  --radius-md:var(--r);
  --radius-lg:var(--r-lg);

  --transition:all .18s var(--ease-spring);

  /* Inherit the site's typography rather than restating a font stack. */
  font-family:var(--font-sans);
  letter-spacing:var(--ls-body);
  background:transparent;
  color:var(--ink);

  /* The wrapper shipped a hard `width:1200px`, which overflows every viewport
     narrower than that — a desktop at 1000px as well as every phone — and is
     the horizontal scroll on this page. 1200px becomes a ceiling instead. */
  width:100% !important;
  max-width:1200px;
  margin-inline:auto;
  min-width:0;
}

/* ---------------------------------------------------------------------
   Controls that broke in the remap, and why.

   This tool was designed dark, where --text-primary was #ffffff: "the
   bright colour". Several controls used it as a SURFACE — the slider knob,
   the toggle knob — not as text. Mapping it to --ink (near-black) inverted
   them, and the slider track (--bg-tertiary, once #1c2029) became --wash,
   which is invisible on a white panel.

   These need light-on-accent semantics rather than a token alias, so they
   are set explicitly instead of being re-pointed.
   --------------------------------------------------------------------- */

/* ---------------------------------------------------------------------
   Sliders, copied verbatim from the contrast checker's .slider-group so
   the two are identical rather than merely similar.

   My earlier override had these exactly inverted: a --paper fill with a
   4px --accent border, which renders as a white donut. The reference is
   the opposite — a solid --accent dot with a 3px --paper ring, so the
   thumb reads as a blue dot separated from the track by a white halo.
   --------------------------------------------------------------------- */
.tdt-app #wp-gradient-tool-wrapper input[type="range"]{
  -webkit-appearance:none;
  appearance:none;
  width:100%;
  height:6px !important;
  border-radius:3px !important;
  background:var(--line) !important;
  outline:none;
}
.tdt-app #wp-gradient-tool-wrapper input[type="range"]::-webkit-slider-thumb{
  -webkit-appearance:none;
  appearance:none;
  width:18px !important;
  height:18px !important;
  border-radius:50% !important;
  background:var(--accent) !important;
  border:3px solid var(--paper) !important;
  box-shadow:0 1px 4px rgba(0,0,0,.2) !important;
  cursor:pointer;
}
.tdt-app #wp-gradient-tool-wrapper input[type="range"]::-moz-range-thumb{
  width:18px !important;
  height:18px !important;
  border-radius:50% !important;
  background:var(--accent) !important;
  border:3px solid var(--paper) !important;
  box-shadow:0 1px 4px rgba(0,0,0,.2) !important;
  cursor:pointer;
}
.tdt-app #wp-gradient-tool-wrapper input[type="range"]::-moz-range-track{
  height:6px !important;
  border-radius:3px !important;
  background:var(--line) !important;
}

/* ---------------------------------------------------------------------
   Toggle. The tool was built dark: track --bg-tertiary (#1c2029) with a
   --text-secondary knob, both of which read clearly against a dark panel.
   Remapped to a light theme those became near-white on white, and my first
   pass made the knob --paper as well — so neither state was visible, on or
   off.

   Rebuilt explicitly: a grey track with a white knob when off, an accent
   track with a white knob when on. The knob carries a border and a shadow
   so it stays legible against both.
   --------------------------------------------------------------------- */
.tdt-app #wp-gradient-tool-wrapper .gg-switch{
  width:48px; height:26px; flex:0 0 auto;
}
/* Measured, not eyeballed. The off-state track was --line on --paper:
   1.25:1, where WCAG 1.4.11 requires 3:1 for the boundary of a UI control.
   --line-hover is no better at 1.48:1. The fill stays light so "off" still
   reads as off, and --faint provides the boundary at 4.83:1. */
.tdt-app #wp-gradient-tool-wrapper .gg-slider-toggle{
  background-color:var(--line) !important;
  border:1.5px solid var(--faint) !important;
  border-radius:26px !important;
}
.tdt-app #wp-gradient-tool-wrapper .gg-slider-toggle:before{
  height:18px !important;
  width:18px !important;
  left:3px !important;
  bottom:3px !important;
  background-color:var(--paper) !important;
  border:1.5px solid var(--faint) !important;   /* 4.83:1 against the knob */
  box-shadow:0 1px 3px rgba(0,0,0,.25) !important;
  border-radius:50% !important;
}
/* ON: accent track, white knob, moved across. */
.tdt-app #wp-gradient-tool-wrapper input:checked + .gg-slider-toggle{
  background-color:var(--accent) !important;
  border-color:var(--accent) !important;
}
.tdt-app #wp-gradient-tool-wrapper input:checked + .gg-slider-toggle:before{
  background-color:#fff !important;
  border-color:rgba(255,255,255,.9) !important;
  transform:translateX(22px) !important;
}
/* The checkbox is visually hidden, so give the visible track the focus ring
   or the control is unusable by keyboard. */
.tdt-app #wp-gradient-tool-wrapper .gg-switch input:focus-visible + .gg-slider-toggle{
  outline:2px solid var(--accent);
  outline-offset:2px;
}

/* Rows that hold a value: the contrast checker's .color-input-row —
   --wash on a hairline, not a white card with a heavier border. */
.tdt-app .gg-control-group > div,
.tdt-app .gg-stop-row,
.tdt-app .gg-rgba-field{
  background:var(--wash) !important;
  border:1px solid var(--line) !important;
  border-radius:var(--r-sm) !important;
  padding:var(--s-2) var(--s-3) !important;
  font-size:var(--fs-xs) !important;
}

/* Sections divided by hairlines, exactly as .panel-section does it. */
.tdt-app .gg-control-group{
  padding-bottom:var(--s-4) !important;
  border-bottom:1px solid var(--line) !important;
}
.tdt-app .gg-control-group:last-child{ border-bottom:none !important; }

/* =====================================================================
   Match the colour wheel and contrast checker exactly.

   Those two share one design language; the gradient tool was authored
   separately and used its own — pill-ish tabs with a background swap,
   rem literals instead of the spacing scale, sentence-case labels, heavy
   custom shadows, a pure-black export box. The values below are copied
   from the wheel tool so all three render identically.

   CSS only. No markup, no JS, no behaviour.
   ===================================================================== */

/* ---------------------------------------------------------------------
   THE LAYOUT, which is the difference that actually mattered.

   The wheel and contrast checker are a flex row: an <aside class="sidebar">
   control rail on the left, a <main class="main-panel"> canvas on the right.
   The gradient tool was a single stacked column
   (grid-template-columns:1fr) with the preview on top and the controls
   underneath — a completely different shape, which is why matching the
   button radius and tab underline did not make it look like the others.

   Rebuilt as the same rail-plus-canvas grid. Source order puts the preview
   first, so the controls are explicitly placed in column 1 and the preview
   in column 2 — no markup change needed.
   --------------------------------------------------------------------- */
.tdt-app .gg-container{
  display:grid !important;
  /* Rail width comes from the shared layer so all five match. */
  grid-template-columns:var(--tool-rail) minmax(0,1fr) !important;
  gap:var(--s-5) !important;
  /* The colour wheel's two columns end level because its rail content happens
     to be long. The gradient's Basic tab has three controls, so stretching the
     rail to the canvas height just produced a tall empty card. Each column
     hugs its own content instead, which is what actually looks right here. */
  align-items:start !important;
  max-width:none;
  width:100%;
}
.tdt-app .gg-controls-section{ grid-column:1; grid-row:1; }
.tdt-app .gg-preview-section{ grid-column:2; grid-row:1; }

/* Surface styling for both sections comes from the shared panel rule in
   EXTRA_TOKENS, which also covers .sidebar and .main-panel — so all three
   tools cannot drift apart. Only the bits specific to this tool are set here. */
/* overflow:hidden was clipping the bottom of the rail — the ANGLE slider was
   cut off by the card edge. The rail scrolls its own content instead, exactly
   like .sidebar in the other two. */
.tdt-app .gg-controls-section{
  overflow:visible !important;
  display:flex;
  flex-direction:column;
}
.tdt-app .gg-preview-section{
  gap:var(--s-4) !important;
  display:flex;
  flex-direction:column;
}

/* The contrast checker nests its preview content in --wash inset cards inside
   the white panel. Same treatment — but ONLY on the tray. The preview box and
   the stops bar both paint a gradient, and forcing --wash over them is what
   left the stops bar rendering as an empty white strip. */
.tdt-app .gg-presets-tray{
  background:var(--wash) !important;
  border:1px solid var(--line) !important;
  border-radius:var(--r) !important;
  padding:var(--s-3) !important;
}
.tdt-app .gg-stops-bar{
  height:52px !important;
  border:1px solid var(--line) !important;
  border-radius:var(--r-sm) !important;
  background:transparent !important;   /* the gradient inside must show */
}
/* Dragging a stop was impossible — click worked, slide did not. The handler
   is `stopsBar.addEventListener('mousedown', e => { if
   (e.target.classList.contains('gg-stop-handle')) ... })`, so the drag only
   starts when the click lands ON a handle. My earlier `.gg-stops-bar > *`
   rule let the gradient layer sit over them, so e.target was the layer and
   isDraggingStop was never set.

   Everything inside the bar except the handles is now transparent to
   pointer events, and the handles sit above, so e.target is always right. */
.tdt-app .gg-stops-bar > *{ border-radius:inherit; }
.tdt-app .gg-stops-bar > *:not(.gg-stop-handle){ pointer-events:none !important; }
.tdt-app .gg-stop-handle{
  pointer-events:auto !important;
  z-index:5;
  /* Stop the browser panning the page instead of dragging the handle. */
  touch-action:none;
  cursor:ew-resize;
}

/* The tab strip runs to the rail's edges, as it does in the wheel tool's
   sidebar, so it needs to cancel the panel padding. */
.tdt-app .gg-tabs{
  margin:calc(var(--s-6) * -1) calc(var(--s-6) * -1) var(--s-4);
}
/* The preview was enormous and square-cornered, so it read as a cropped slab
   rather than a panel. aspect-ratio on a ~1000px-wide column produces a very
   tall box whatever the cap says, so it is given an explicit height instead,
   in proportion with the rail beside it — and its corners are rounded like
   every other surface here. */
.tdt-app .gg-preview-box{
  aspect-ratio:auto !important;
  height:clamp(240px, 32vh, 360px) !important;
  min-height:0 !important;
  max-height:none !important;
  border-radius:var(--r-lg) !important;
  border:1px solid var(--line) !important;
  box-shadow:none !important;
  overflow:hidden !important;
}
/* The gradient layers inside must follow the rounded corners, or the colour
   squares off at the box edge and looks clipped. */
.tdt-app .gg-preview-box > *{ border-radius:inherit !important; }

/* Below the shared breakpoint all three stack, and the preview leads.
   920px, matching shared_tool_layout.css — every tool collapses at the same
   width rather than each at its own. */
@media(max-width:920px){
  .tdt-app .gg-container{
    grid-template-columns:1fr !important;
    gap:var(--s-4) !important;
  }
  .tdt-app .gg-preview-section{ grid-column:1; grid-row:1; }
  .tdt-app .gg-controls-section{ grid-column:1; grid-row:2; }
  .tdt-app .gg-preview-box{ min-height:min(60vw, 320px) !important; }
}

/* Tabs: underline, not a background swap. Exactly the wheel tool's values —
   faint by default, ink when active, 2px accent underline, no fill. */
.tdt-app .gg-tabs{
  display:flex;
  gap:0;
  border-bottom:1px solid var(--line) !important;
  background:transparent !important;
  padding:0 var(--s-5);
  overflow-x:auto;
  flex-shrink:0;
}
.tdt-app .gg-tab-btn{
  flex:0 0 auto !important;
  padding:var(--s-3) var(--s-3) !important;
  font-family:var(--font-sans);
  font-size:var(--fs-sm) !important;
  font-weight:var(--fw-medium) !important;
  color:var(--faint) !important;
  background:transparent !important;
  border:none;
  border-bottom:2px solid transparent !important;
  border-radius:0 !important;
  transition:all .2s var(--ease-spring);
}
.tdt-app .gg-tab-btn:hover{ color:var(--ink-2) !important; }
.tdt-app .gg-tab-btn.active{
  color:var(--ink) !important;
  border-bottom-color:var(--accent) !important;
  background:transparent !important;
}

/* Sections divided by hairlines, on the site's spacing scale. */
.tdt-app .gg-tab-content{
  padding:0 !important;
  gap:var(--s-4) !important;
}
.tdt-app .gg-control-group{ gap:var(--s-2) !important; }
.tdt-app .gg-btn-row{ gap:var(--s-3) !important; }

/* Labels: the uppercase micro-label the other two use. */
.tdt-app #wp-gradient-tool-wrapper label,
.tdt-app .gg-section-label{
  font-size:var(--fs-2xs) !important;
  font-weight:var(--fw-semi) !important;
  color:var(--faint) !important;
  text-transform:uppercase;
  letter-spacing:var(--ls-caps);
  margin-bottom:var(--s-2);
}

/* Buttons: the wheel tool's primary and ghost. */
.tdt-app .gg-btn{
  padding:var(--s-2) var(--s-4) !important;
  border-radius:var(--r-sm) !important;
  background:var(--accent) !important;
  color:var(--accent-ink, #fff) !important;
  font-family:var(--font-sans);
  font-size:var(--fs-sm) !important;
  font-weight:var(--fw-semi) !important;
  border:none !important;
  box-shadow:none !important;
  transition:all .18s var(--ease-spring);
}
.tdt-app .gg-btn:hover{ filter:brightness(.94); }
.tdt-app .gg-btn-ghost{
  background:var(--wash) !important;
  border:1px solid var(--line) !important;
  color:var(--ink) !important;
}
.tdt-app .gg-btn-ghost:hover{ background:var(--header-hover) !important; }

.tdt-app .gg-preset-btn{ border-radius:var(--r-sm) !important; }

/* The export box was pure black with its own mono stack. It is code, so it
   gets --wash and the site's mono, like every other code surface here. */
.tdt-app .gg-export-box{
  background:var(--wash) !important;
  border:1px solid var(--line) !important;
  border-radius:var(--r-sm) !important;
  color:var(--ink) !important;
  padding:var(--s-4) !important;
  font-family:var(--font-mono) !important;
  font-size:var(--fs-sm) !important;
  box-shadow:none !important;
}

/* Headings inside the tool use the display face, like every other heading
   on the site. */
.tdt-app .gg-container h2,
.tdt-app .gg-container h3,
.tdt-app .gg-tab{
  font-family:var(--font-display);
  letter-spacing:var(--ls-heading);
}

/* The export box is code, so it gets the site's mono stack. */
.tdt-app .gg-export-box,
.tdt-app .gg-export-box code,
.tdt-app .gg-export-box pre{
  font-family:var(--font-mono);
  font-size:var(--fs-sm);
}

/* Air and width, consistent with the other two tools. */
.tdt-app .gg-container{
  max-width:none;
  width:100%;
  display:flex;
  flex-direction:column;
  gap:var(--s-5);
}
.tdt-app .gg-preview-box{ border-radius:var(--r-lg); }

/* Touch targets on small screens. Aligned to the shared 920px breakpoint. */
@media(max-width:920px){
  .tdt-app .gg-container{ gap:var(--s-4); }
  .tdt-app .gg-btn-row button,
  .tdt-app .gg-tab{ min-height:44px; }
}

/* Both panels keep the shared padding explicitly, so nothing inside can end
   up flush against the card edge the way the preview did. */
.tdt-app .gg-preview-section,
.tdt-app .gg-controls-section{ padding:var(--s-5) !important; }

/* The rail's tab strip still runs edge to edge, so it cancels that padding. */
.tdt-app .gg-tabs{
  margin:calc(var(--s-5) * -1) calc(var(--s-5) * -1) var(--s-4) !important;
  padding:0 var(--s-4) !important;
}

/* Hex field next to each stop's native picker — the picker alone means the
   only way to land on an exact shade is dragging inside its saturation
   square, which the wildcard reset above also strips bare (0 padding, no
   border) without this. */
.tdt-app .gg-stop-hex{
  flex:1 1 90px; min-width:80px;
  font-family:var(--font-mono) !important; font-size:var(--fs-xs) !important;
  color:var(--ink) !important; background:var(--paper) !important;
  border:1px solid var(--line) !important; border-radius:var(--r-sm) !important;
  padding:var(--s-2) var(--s-3) !important; min-height:44px;
}
.tdt-app .gg-stop-hex:focus{ outline:2px solid var(--accent); outline-offset:1px; border-color:var(--accent) !important; }

/* ==========================================================================
   SHARED TOOL RESPONSIVE — appended LAST, after every tool's _enhance.css.

   Why last, and not merged into shared_tool_layout.css: the enhance files
   set things like `.form-group input{ min-height:40px; font-size:13px }`
   with no media query. A breakpoint rule of equal specificity placed before
   them loses on source order, so the phone sizing silently did nothing —
   measured 20 fields under 44px and a 13px font on a 390px viewport even
   though the rules existed.

   Everything here is a floor, not a redesign: a tool may set whatever it
   likes for desktop, but below these widths the ergonomics win.
   ========================================================================== */

/* --------------------------------------------------------------- tablet -- */
@media(max-width:920px){
  /* The collapse itself. One breakpoint for all five, so nothing is stacked
     on a screen where its neighbour is still side by side. !important
     because the base rule it overrides is itself !important — it has to be,
     to beat the tools' own inline-authored layouts. */
  .tdt-app .app,
  .tdt-app .gg-container{
    grid-template-columns:minmax(0,1fr) !important;
  }
  .tdt-app #invoice-tool{
    grid-template-columns:minmax(0,1fr) !important;
  }

  /* Stacked: the rail is now a full-width band, so its right edge would be a
     stray vertical line down the middle of nothing. */
  .tdt-app .app > .sidebar,
  .tdt-app .sidebar{
    border-right:none !important;
    border-bottom:1px solid var(--line) !important;
    max-height:none !important;
    overflow:visible !important;
  }
  .tdt-app .app > .main-panel{ min-height:0 !important; }
}

/* ---------------------------------------------------------------- phone -- */
@media(max-width:640px){
  /* 44px is the tap-target floor; 16px is the point below which iOS Safari
     zooms the whole page when a field is focused, which then leaves the user
     scrolled sideways on a layout that was fine. */
  .tdt-app input:not([type="color"]):not([type="range"]):not([type="checkbox"]):not([type="radio"]),
  .tdt-app select,
  .tdt-app textarea{
    min-height:44px !important;
    font-size:16px !important;
  }

  /* Dense in-table inputs are the exception: forcing 16px there would blow
     the column widths apart. They stay compact but keep the tap height. */
  .tdt-app table input{
    font-size:14px !important;
    min-height:40px !important;
  }

  /* Wide content scrolls inside its own box. The page itself must never
     scroll sideways. */
  .tdt-app .table-scroll,
  .tdt-app #items-table{
    max-width:100%;
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
  }

  /* Panels get their padding back down to something proportional to a
     360-400px screen rather than a desktop rail. */
  .tdt-app .sidebar,
  .tdt-app .main-panel{ padding:var(--s-4) !important; }
}
TDT_GRADIENT_GENERATOR_CSS
,
			'html' => <<<'TDT_GRADIENT_GENERATOR_HTML'
<div id="wp-gradient-tool-wrapper">
    <div class="gg-container">
        <!-- LEFT: PREVIEW AREA -->
        <div class="gg-preview-section">
            <div class="tdt-canvas-header">
                <span class="tdt-canvas-header__title">Preview</span>
                <div class="tdt-canvas-header__actions">
                    <button class="tdt-export-btn" id="tdtGradientExportBtn" type="button">Export</button>
                </div>
            </div>

            <!-- Presets Tray -->
            <div class="gg-control-group" style="margin-bottom: -0.5rem;">
                <label>Quick Presets</label>
                <div class="gg-presets-tray" id="ggPresetsTray"></div>
            </div>

            <div class="gg-preview-box" id="ggPreviewBox">
                <div class="gg-gradient-layer" id="ggGradientLayer"></div>
                <div class="gg-noise-layer" id="ggNoiseLayer"></div>
                <div class="gg-angle-handle" id="ggAngleHandle" title="Drag to change angle"></div>
            </div>
            
            <!-- Color Stops Visual Bar -->
            <div class="gg-stops-bar" id="ggStopsBar"></div>
            
            <div class="gg-btn-row">
                <button class="gg-btn gg-btn-ghost" id="ggAddStop">+ Add Color Stop</button>
            </div>
        </div>

        <!-- RIGHT: CONTROLS AREA -->
        <div class="gg-controls-section">
            <div class="gg-tabs">
                <button class="gg-tab-btn active" data-tab="basic">Basic</button>
                <button class="gg-tab-btn" data-tab="grain">Grain</button>
                <button class="gg-tab-btn" data-tab="anim">Animation</button>
                <button class="gg-tab-btn" data-tab="export">Export</button>
            </div>

            <!-- TAB: BASIC STOPS -->
            <div class="gg-tab-content active" data-content="basic">
                <div class="gg-control-group" id="ggStopsContainer">
                    <label>Color Stops</label>
                </div>
                <div class="gg-control-group">
                    <label>Angle <span class="gg-value-tag" id="ggAngleValue">90°</span></label>
                    <input type="range" id="ggAngleSlider" min="0" max="360" value="90">
                </div>
            </div>

            <!-- TAB: GRAIN EFFECTS -->
            <div class="gg-tab-content" data-content="grain">
                <div class="gg-control-group">
                    <label>Grain Opacity <span class="gg-value-tag" id="ggOpacityValue">0%</span></label>
                    <input type="range" id="ggOpacitySlider" min="0" max="100" value="0">
                </div>
                <div class="gg-control-group">
                    <label>Grain Density (Size) <span class="gg-value-tag" id="ggDensityValue">0.50</span></label>
                    <input type="range" id="ggDensitySlider" min="1" max="100" value="50">
                </div>
                <div class="gg-control-group">
                    <label>Blend Mode</label>
                    <select id="ggBlendMode">
                        <option value="overlay">Overlay</option>
                        <option value="soft-light">Soft Light</option>
                        <option value="multiply">Multiply</option>
                        <option value="screen">Screen</option>
                    </select>
                </div>
            </div>

            <!-- TAB: ANIMATION -->
            <div class="gg-tab-content" data-content="anim">
                <div class="gg-control-group">
                    <label style="display: flex; align-items: center; justify-content: space-between;">
                        Animate Gradient Angle 
                        <label class="gg-switch">
                            <input type="checkbox" id="ggAnimToggle">
                            <span class="gg-slider-toggle"></span>
                        </label>
                    </label>
                </div>
                <div class="gg-control-group">
                    <label>Speed (Seconds per loop) <span class="gg-value-tag" id="ggSpeedValue">5s</span></label>
                    <input type="range" id="ggSpeedSlider" min="1" max="20" value="5">
                </div>
            </div>

            <!-- TAB: EXPORT -->
            <div class="gg-tab-content" data-content="export">
                <div class="gg-control-group">
                    <label>CSS Code</label>
                    <div class="gg-export-box" id="ggCssOutput"></div>
                </div>
                <div class="gg-btn-row">
                    <button class="gg-btn" id="ggCopyCss">Copy CSS</button>
                    <button class="gg-btn gg-btn-ghost" id="ggCopyTailwind">Copy Tailwind Config</button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="gg-toast" id="ggToast">Copied to clipboard!</div>
</div>
TDT_GRADIENT_GENERATOR_HTML
,
			'js' => <<<'TDT_GRADIENT_GENERATOR_JS'
/* Clipboard.
   All three tools call navigator.clipboard.writeText(...) with no .catch(),
   which fails silently. tdtCopy adds three things that matter:

     1. A real fallback. The async API rejects for ordinary reasons — an
        unfocused document, a permissions policy, an insecure context.
     2. Honest reporting. The tools call .then(() => showToast('Copied!')),
        so a shim that merely resolves(false) still claims success. When both
        methods fail this rejects, so the toast does not lie.
     3. A last resort that always works: select the text so the visitor can
        press the shortcut themselves, and say so. */
function tdtCopy(text){
  text = String(text == null ? '' : text);

  function legacy(){
    try{
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly','');
      ta.style.cssText = 'position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var ok = document.execCommand('copy');
      document.body.removeChild(ta);
      return ok;
    }catch(e){ return false; }
  }

  /* An unfocused document is the most common reason writeText rejects. */
  try{ window.focus(); }catch(e){}

  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text)
      .then(function(){ return true; })
      .catch(function(){
        if (legacy()) { return true; }
        return Promise.reject(new Error('clipboard unavailable'));
      });
  }
  if (legacy()) { return Promise.resolve(true); }
  return Promise.reject(new Error('clipboard unavailable'));
}

/* When a copy genuinely cannot happen, select the source text so the visitor
   can copy it by hand, and tell them — rather than showing a success toast
   for something that did not occur. */
window.addEventListener('DOMContentLoaded', function(){
  var app = document.querySelector('.tdt-app');
  if (!app) { return; }
  app.addEventListener('click', function(e){
    var btn = e.target.closest('button');
    if (!btn) { return; }
    var label = (btn.textContent || '').toLowerCase();
    if (label.indexOf('copy') === -1) { return; }
    setTimeout(function(){
      if (!window.__tdtCopyFailed) { return; }
      window.__tdtCopyFailed = false;
      var out = app.querySelector('#ggCssOutput, .gg-export-box, pre, code');
      if (!out) { return; }
      try{
        var r = document.createRange();
        r.selectNodeContents(out);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(r);
      }catch(err){}
    }, 60);
  }, true);
});

/* A detached <a download> click is unreliable in Chrome and a no-op in
   Firefox. The element has to be in the document. */
function tdtDownload(href, filename){
  var a=document.createElement('a');
  a.href=href; a.download=filename; a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){ if(a.parentNode){ a.parentNode.removeChild(a); } }, 0);
}


(function() {
    'use strict';

    // --- PRESETS DATA ---
    const presets = [
        { name: 'Sunset', stops: [{color: '#ff512f', position: 0}, {color: '#dd2476', position: 100}], angle: 45, grain: {opacity: 0, density: 0.5, blendMode: 'overlay'}, animation: {active: false, speed: 5} },
        { name: 'Ocean', stops: [{color: '#2E3192', position: 0}, {color: '#1BFFFF', position: 100}], angle: 90, grain: {opacity: 0, density: 0.5, blendMode: 'overlay'}, animation: {active: false, speed: 5} },
        { name: 'Cyberpunk', stops: [{color: '#00dbde', position: 0}, {color: '#fc00ff', position: 100}], angle: 120, grain: {opacity: 15, density: 0.8, blendMode: 'overlay'}, animation: {active: false, speed: 5} },
        { name: 'Aurora', stops: [{color: '#00c9ff', position: 0}, {color: '#92fe9d', position: 100}], angle: 90, grain: {opacity: 10, density: 0.3, blendMode: 'soft-light'}, animation: {active: true, speed: 8} },
        { name: 'Deep Space', stops: [{color: '#232526', position: 0}, {color: '#414345', position: 100}], angle: 135, grain: {opacity: 25, density: 0.9, blendMode: 'screen'}, animation: {active: false, speed: 5} },
        { name: 'Neon Vibes', stops: [{color: '#f10e9c', position: 0}, {color: '#8a2be2', position: 50}, {color: '#00eaff', position: 100}], angle: 90, grain: {opacity: 20, density: 0.6, blendMode: 'overlay'}, animation: {active: true, speed: 4} }
    ];

    // --- STATE MANAGEMENT ---
    const state = {
        stops: [
            { color: '#4f46e5', position: 0 },
            { color: '#9333ea', position: 100 }
        ],
        angle: 90,
        grain: { opacity: 0, density: 0.5, blendMode: 'overlay' },
        animation: { active: false, speed: 5 }
    };

    // --- DOM REFERENCES ---
    const wrapper = document.getElementById('wp-gradient-tool-wrapper');
    const previewBox = wrapper.querySelector('#ggPreviewBox');
    const gradientLayer = wrapper.querySelector('#ggGradientLayer');
    const noiseLayer = wrapper.querySelector('#ggNoiseLayer');
    const angleHandle = wrapper.querySelector('#ggAngleHandle');
    const stopsBar = wrapper.querySelector('#ggStopsBar');
    const stopsContainer = wrapper.querySelector('#ggStopsContainer');
    const cssOutput = wrapper.querySelector('#ggCssOutput');
    const toast = wrapper.querySelector('#ggToast');
    const presetsTray = wrapper.querySelector('#ggPresetsTray');

    // --- CORE RENDER FUNCTION ---
    function render() {
        // 1. Sort stops by position
        state.stops.sort((a, b) => a.position - b.position);

        // 2. Build CSS Gradient String
        const stopsString = state.stops.map(s => `${s.color} ${s.position}%`).join(', ');
        const gradientCSS = `linear-gradient(${state.angle}deg, ${stopsString})`;
        
        // 3. Apply to Preview
        gradientLayer.style.background = gradientCSS;

        // 4. Generate SVG Noise
        const svg = `<svg xmlns='http://www.w3.org/2000/svg' width='200' height='200'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='${state.grain.density}' numOctaves='3' stitchTiles='stitch'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>`;
        const noiseUrl = `url("data:image/svg+xml;utf8,${encodeURIComponent(svg).replace(/'/g, '%27')}")`;
        
        noiseLayer.style.backgroundImage = noiseUrl;
        noiseLayer.style.opacity = state.grain.opacity / 100;
        noiseLayer.style.mixBlendMode = state.grain.blendMode;

        // 5. Update Angle Handle Visual
        angleHandle.style.transform = `rotate(${state.angle}deg)`;

        // 6. Render Color Stop UI (Bar & Inputs)
        renderStopsUI();

        // 7. Update Export Code
        updateExportCode(gradientCSS, noiseUrl);

        // 8. Handle Animation
        updateAnimation();
        
        // 9. Sync Inputs to State
        syncControlInputs();
    }

    // --- SYNC INPUTS ---
    // Ensures sliders/toggles match the state object (crucial for presets)
    function syncControlInputs() {
        wrapper.querySelector('#ggAngleSlider').value = state.angle;
        wrapper.querySelector('#ggAngleValue').innerText = `${state.angle}°`;
        
        wrapper.querySelector('#ggOpacitySlider').value = state.grain.opacity;
        wrapper.querySelector('#ggOpacityValue').innerText = `${state.grain.opacity}%`;
        
        const densityVal = Math.round(state.grain.density * 100);
        wrapper.querySelector('#ggDensitySlider').value = densityVal;
        wrapper.querySelector('#ggDensityValue').innerText = state.grain.density.toFixed(2);
        
        wrapper.querySelector('#ggBlendMode').value = state.grain.blendMode;
        
        wrapper.querySelector('#ggAnimToggle').checked = state.animation.active;
        wrapper.querySelector('#ggSpeedSlider').value = state.animation.speed;
        wrapper.querySelector('#ggSpeedValue').innerText = `${state.animation.speed}s`;
    }

    // --- RENDER COLOR STOPS UI ---
    function renderStopsUI() {
        // Bar Handles
        stopsBar.innerHTML = '';
        state.stops.forEach((stop, index) => {
            const handle = document.createElement('div');
            handle.className = 'gg-stop-handle';
            handle.style.left = `${stop.position}%`;
            handle.style.setProperty('--c', stop.color);
            handle.dataset.index = index;
            stopsBar.appendChild(handle);
        });

        // Control Panel Inputs
        stopsContainer.innerHTML = '<label>Color Stops</label>';
        state.stops.forEach((stop, index) => {
            const group = document.createElement('div');
            group.className = 'gg-color-picker-wrapper';
            
            const colorInput = document.createElement('input');
            colorInput.type = 'color';
            colorInput.value = stop.color;
            colorInput.dataset.index = index;
            colorInput.addEventListener('input', (e) => {
                state.stops[index].color = e.target.value;
                clearActivePreset();
                render();
            });

            /* The native picker alone means the only way to get an exact
               shade is dragging inside its saturation square — imprecise
               with a mouse. A hex field next to it makes exact entry
               possible, same as typing a hex code anywhere else in the
               suite. Committed on change (blur/Enter), not input, so it
               does not fight the user mid-keystroke; render() re-derives
               this same field from state afterwards regardless. */
            const hexInput = document.createElement('input');
            hexInput.type = 'text';
            hexInput.className = 'gg-stop-hex';
            hexInput.value = stop.color;
            hexInput.spellcheck = false;
            hexInput.autocomplete = 'off';
            hexInput.maxLength = 7;
            hexInput.title = 'Type a hex code and press Enter';
            hexInput.dataset.index = index;
            hexInput.addEventListener('change', (e) => {
                var v = e.target.value.trim();
                if (v[0] !== '#') { v = '#' + v; }
                if (/^#[0-9a-f]{3}$/i.test(v)) {
                    v = '#' + v[1]+v[1] + v[2]+v[2] + v[3]+v[3];
                }
                if (!/^#[0-9a-f]{6}$/i.test(v)) {
                    e.target.value = state.stops[index].color;
                    return;
                }
                state.stops[index].color = v;
                clearActivePreset();
                render();
            });

            const posInput = document.createElement('input');
            posInput.type = 'range';
            posInput.min = 0; posInput.max = 100; posInput.value = stop.position;
            posInput.style.flex = '1';
            posInput.dataset.index = index;
            posInput.addEventListener('input', (e) => {
                state.stops[index].position = parseInt(e.target.value);
                clearActivePreset();
                render();
            });

            const removeBtn = document.createElement('button');
            removeBtn.className = 'gg-btn gg-btn-ghost';
            removeBtn.innerText = 'X';
            removeBtn.style.padding = '0 1rem';
            removeBtn.style.minHeight = '44px';
            removeBtn.disabled = state.stops.length <= 2;
            if(removeBtn.disabled) removeBtn.style.opacity = '0.3';
            removeBtn.addEventListener('click', () => {
                state.stops.splice(index, 1);
                clearActivePreset();
                render();
            });

            group.appendChild(colorInput);
            group.appendChild(hexInput);
            group.appendChild(posInput);
            group.appendChild(removeBtn);
            stopsContainer.appendChild(group);
        });
    }

    // --- PRESETS LOGIC ---
    function renderPresets() {
        presetsTray.innerHTML = '';
        presets.forEach((preset, index) => {
            const btn = document.createElement('button');
            btn.className = 'gg-preset-btn';
            btn.title = preset.name;
            btn.dataset.index = index;
            
            // Generate background string for the button itself
            const stopsStr = preset.stops.map(s => `${s.color} ${s.position}%`).join(', ');
            btn.style.background = `linear-gradient(${preset.angle}deg, ${stopsStr})`;
            
            btn.addEventListener('click', () => {
                // Deep clone the preset to avoid reference mutation
                const clonedPreset = JSON.parse(JSON.stringify(preset));
                state.stops = clonedPreset.stops;
                state.angle = clonedPreset.angle;
                state.grain = clonedPreset.grain;
                state.animation = clonedPreset.animation;
                
                // Update active visual state
                wrapper.querySelectorAll('.gg-preset-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                render();
            });
            presetsTray.appendChild(btn);
        });
    }

    function clearActivePreset() {
        wrapper.querySelectorAll('.gg-preset-btn').forEach(b => b.classList.remove('active'));
    }

    // --- EXPORT CODE GENERATOR ---
    function updateExportCode(gradientCSS, noiseUrl) {
        /* The grain layer only rendered on screen once its opacity slider
           left 0 -- but this always emitted its ::after block regardless,
           so copying the CSS for a plain gradient (the common case, grain
           defaults to off) came with an unused pseudo-element carrying an
           inline SVG noise filter as baggage. Omitted when there's nothing
           for it to do. */
        let cssText = `.gradient-element {
  background: -webkit-${gradientCSS};
  background: ${gradientCSS};
  position: relative;
}`;
        if (state.grain.opacity > 0) {
            cssText += `

.gradient-element::after {
  content: "";
  position: absolute;
  inset: 0;
  background-image: ${noiseUrl};
  opacity: ${state.grain.opacity / 100};
  mix-blend-mode: ${state.grain.blendMode};
  pointer-events: none;
}`;
        }
        cssOutput.textContent = cssText;
    }

    // --- ANIMATION LOGIC ---
    let animReq;
    let currentAngle = state.angle;
    let lastTime = null;

    function animateLoop(timestamp) {
        if (!lastTime) lastTime = timestamp;
        const delta = (timestamp - lastTime) / 1000; 
        lastTime = timestamp;

        const increment = (360 / state.animation.speed) * delta;
        currentAngle = (currentAngle + increment) % 360;
        
        state.angle = Math.round(currentAngle);
        const stopsString = state.stops.map(s => `${s.color} ${s.position}%`).join(', ');
        gradientLayer.style.background = `linear-gradient(${state.angle}deg, ${stopsString})`;
        angleHandle.style.transform = `rotate(${state.angle}deg)`;
        
        // Only update angle slider value visually, don't trigger full render to save performance
        wrapper.querySelector('#ggAngleSlider').value = state.angle;
        wrapper.querySelector('#ggAngleValue').innerText = `${state.angle}°`;

        if (state.animation.active) {
            animReq = requestAnimationFrame(animateLoop);
        }
    }

    function updateAnimation() {
        if (state.animation.active) {
            cancelAnimationFrame(animReq);
            lastTime = null;
            currentAngle = state.angle;
            animReq = requestAnimationFrame(animateLoop);
        } else {
            cancelAnimationFrame(animReq);
        }
    }

    // --- EVENT LISTENERS ---

    // Tabs
    wrapper.querySelectorAll('.gg-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            wrapper.querySelectorAll('.gg-tab-btn').forEach(b => b.classList.remove('active'));
            wrapper.querySelectorAll('.gg-tab-content').forEach(c => c.classList.remove('active'));
            btn.classList.add('active');
            wrapper.querySelector(`[data-content="${btn.dataset.tab}"]`).classList.add('active');
        });
    });

    // Angle Slider
    const angleSlider = wrapper.querySelector('#ggAngleSlider');
    angleSlider.addEventListener('input', (e) => {
        clearActivePreset();
        if (state.animation.active) {
            state.animation.active = false;
            wrapper.querySelector('#ggAnimToggle').checked = false;
        }
        state.angle = parseInt(e.target.value);
        wrapper.querySelector('#ggAngleValue').innerText = `${state.angle}°`;
        render();
    });

    // Angle Handle Drag (Preview Box)
    let isDraggingAngle = false;
    angleHandle.addEventListener('mousedown', (e) => { isDraggingAngle = true; e.preventDefault(); });
    angleHandle.addEventListener('touchstart', (e) => { isDraggingAngle = true; }, {passive: true});
    
    window.addEventListener('mousemove', (e) => {
        if(!isDraggingAngle) return;
        handleAngleDrag(e.clientX, e.clientY);
    });
    window.addEventListener('touchmove', (e) => {
        if(!isDraggingAngle) return;
        handleAngleDrag(e.touches[0].clientX, e.touches[0].clientY);
    }, {passive: true});

    window.addEventListener('mouseup', () => isDraggingAngle = false);
    window.addEventListener('touchend', () => isDraggingAngle = false);

    function handleAngleDrag(x, y) {
        clearActivePreset();
        const rect = angleHandle.getBoundingClientRect();
        const cx = rect.left + rect.width / 2;
        const cy = rect.top + rect.height / 2;
        const rad = Math.atan2(y - cy, x - cx);
        let deg = Math.round(rad * (180 / Math.PI)) + 90;
        if (deg < 0) deg += 360;
        
        if (state.animation.active) {
            state.animation.active = false;
            wrapper.querySelector('#ggAnimToggle').checked = false;
        }
        
        state.angle = deg;
        angleSlider.value = deg;
        wrapper.querySelector('#ggAngleValue').innerText = `${deg}°`;
        render();
    }

    // Color Stop Bar Dragging
    let isDraggingStop = false;
    let dragStopIndex = null;
    
    stopsBar.addEventListener('mousedown', (e) => {
        if(e.target.classList.contains('gg-stop-handle')) {
            isDraggingStop = true;
            dragStopIndex = parseInt(e.target.dataset.index);
            clearActivePreset();
            e.preventDefault();
        }
    });
    stopsBar.addEventListener('touchstart', (e) => {
        if(e.target.classList.contains('gg-stop-handle')) {
            isDraggingStop = true;
            dragStopIndex = parseInt(e.target.dataset.index);
            clearActivePreset();
        }
    }, {passive: true});

    window.addEventListener('mousemove', (e) => {
        if(!isDraggingStop) return;
        handleStopDrag(e.clientX);
    });
    window.addEventListener('touchmove', (e) => {
        if(!isDraggingStop) return;
        handleStopDrag(e.touches[0].clientX);
    }, {passive: true});

    window.addEventListener('mouseup', () => isDraggingStop = false);
    window.addEventListener('touchend', () => isDraggingStop = false);

    function handleStopDrag(x) {
        const rect = stopsBar.getBoundingClientRect();
        let pos = Math.round(((x - rect.left) / rect.width) * 100);
        pos = Math.max(0, Math.min(100, pos)); 
        state.stops[dragStopIndex].position = pos;
        render();
    }

    // Add Stop Button
    wrapper.querySelector('#ggAddStop').addEventListener('click', () => {
        if(state.stops.length >= 5) return showToast('Max 5 stops allowed');
        clearActivePreset();
        let biggestGap = 0;
        let bestPos = 50;
        for(let i = 0; i < state.stops.length - 1; i++) {
            const gap = state.stops[i+1].position - state.stops[i].position;
            if(gap > biggestGap) {
                biggestGap = gap;
                bestPos = state.stops[i].position + Math.floor(gap / 2);
            }
        }
        const newColor = '#' + Math.floor(Math.random()*16777215).toString(16).padStart(6, '0');
        state.stops.push({ color: newColor, position: bestPos });
        render();
    });

    // Grain Controls
    wrapper.querySelector('#ggOpacitySlider').addEventListener('input', (e) => {
        clearActivePreset();
        state.grain.opacity = parseInt(e.target.value);
        wrapper.querySelector('#ggOpacityValue').innerText = `${e.target.value}%`;
        render();
    });
    wrapper.querySelector('#ggDensitySlider').addEventListener('input', (e) => {
        clearActivePreset();
        state.grain.density = (parseInt(e.target.value) / 100).toFixed(2);
        wrapper.querySelector('#ggDensityValue').innerText = state.grain.density;
        render();
    });
    wrapper.querySelector('#ggBlendMode').addEventListener('change', (e) => {
        clearActivePreset();
        state.grain.blendMode = e.target.value;
        render();
    });

    // Animation Controls
    wrapper.querySelector('#ggAnimToggle').addEventListener('change', (e) => {
        clearActivePreset();
        state.animation.active = e.target.checked;
        render();
    });
    wrapper.querySelector('#ggSpeedSlider').addEventListener('input', (e) => {
        clearActivePreset();
        state.animation.speed = parseInt(e.target.value);
        wrapper.querySelector('#ggSpeedValue').innerText = `${e.target.value}s`;
        if(state.animation.active) updateAnimation();
    });

    // Export Buttons
    wrapper.querySelector('#ggCopyCss').addEventListener('click', () => {
        tdtCopy(cssOutput.textContent).then(() => showToast('CSS Copied!'));
    });
    
    wrapper.querySelector('#ggCopyTailwind').addEventListener('click', () => {
        const stopsString = state.stops.map(s => `${s.color} ${s.position}%`).join(', ');
        const tailwindConfig = `// tailwind.config.js
module.exports = {
  theme: {
    extend: {
      backgroundImage: {
        'custom-gradient': 'linear-gradient(${state.angle}deg, ${stopsString})',
      }
    }
  }
}`;
        tdtCopy(tailwindConfig).then(() => showToast('Tailwind Config Copied!'));
    });

    // Toast Helper
    function showToast(msg) {
        toast.innerText = msg;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 2000);
    }

    // INIT
    renderPresets();
    render();

    /* ---- Shared swatch tray integration (thedesigntools.site) ----
       Stop colour inputs are torn down and rebuilt on every render() call
       (stopsContainer.innerHTML is reset each time), so a listener attached
       directly to one would not survive the next edit — delegated on the
       stable container instead. 'focusin' bubbles (plain 'focus' does not),
       tracking which stop was last touched; 'change' fires once per commit
       on a native colour picker, separate from the tool's own 'input'
       listener above, which fires continuously while dragging inside the
       picker and would otherwise spam the tray. */
    /* Guard lives inside each callback, not around registration — see the
       matching comment in color-wheel.html for why. */
    if (stopsContainer) {
      var tdtActiveStopIndex = 0;
      stopsContainer.addEventListener('focusin', function(e){
        if (e.target.matches('input[type="color"], .gg-stop-hex')) {
          tdtActiveStopIndex = parseInt(e.target.dataset.index, 10) || 0;
        }
      });
      stopsContainer.addEventListener('change', function(e){
        tdtSaveGradientState();
        if (typeof window.tdtAddSwatch !== 'function') { return; }
        if (e.target.matches('input[type="color"], .gg-stop-hex')) {
          window.tdtAddSwatch(e.target.value);
        }
      });
      // Remove-stop buttons are recreated on every render(), same as the
      // colour/position inputs, so this is delegated too — checked broadly
      // for the stop rows' own ghost-button class rather than by id, since
      // none is assigned to them individually.
      stopsContainer.addEventListener('click', function(e){
        if (e.target.matches('.gg-btn-ghost')) { tdtSaveGradientState(); }
      });
    }

    window.tdtApplySwatch = function(hex){
      var idx = (typeof tdtActiveStopIndex !== 'undefined') ? tdtActiveStopIndex : 0;
      if (!state.stops[idx]) { idx = 0; }
      if (!state.stops[idx]) { return; }
      state.stops[idx].color = hex;
      clearActivePreset();
      render();
    };

    /* ---- Persist working state across navigation (thedesigntools.site) ----
       render() itself is called on every single 'input' event too (every
       drag frame while a colour picker is open), so hooking a save inside it
       directly — the same single-universal-point trick used for CMF — would
       write to localStorage dozens of times per gesture. Saving only stays
       tied to 'change'-tier events (release/commit), matching the swatch
       tray's own frequency discipline, plus the Add Stop button and the
       angle slider's own 'change'. */
    function tdtSaveGradientState(){
      if (typeof window.tdtSaveState !== 'function') { return; }
      window.tdtSaveState('gradient-generator', {
        stops: state.stops, angle: state.angle,
        grain: state.grain, animation: state.animation,
      });
    }
    var ggAddStopBtn = wrapper.querySelector('#ggAddStop');
    if (ggAddStopBtn) { ggAddStopBtn.addEventListener('click', tdtSaveGradientState); }
    var ggAngleSlider = wrapper.querySelector('#ggAngleSlider');
    if (ggAngleSlider) { ggAngleSlider.addEventListener('change', tdtSaveGradientState); }

    /* Restore. Runs synchronously right after the tool's own render() call
       at the bottom of its own init, in the same tick, before paint — no
       visible flash of the default two-stop indigo-to-purple gradient. */
    (function(){
      if (typeof window.tdtLoadState !== 'function') { return; }
      var saved = window.tdtLoadState('gradient-generator');
      if (!saved) { return; }
      if (Array.isArray(saved.stops) && saved.stops.length >= 2) {
        state.stops = saved.stops;
      }
      if (typeof saved.angle === 'number') { state.angle = saved.angle; }
      if (saved.grain) { state.grain = saved.grain; }
      if (saved.animation) { state.animation = saved.animation; }
      clearActivePreset();
      render();
    })();

    var tdtGradientExportBtn = wrapper.querySelector('#tdtGradientExportBtn');
    if (tdtGradientExportBtn) {
      tdtGradientExportBtn.addEventListener('click', function(){
        var exportTab = wrapper.querySelector('.gg-tab-btn[data-tab="export"]');
        if (exportTab) { exportTab.click(); }
      });
    }
})();
TDT_GRADIENT_GENERATOR_JS
,
		),
		'cmf-spec-generator' => array(
			'title' => 'CMF Spec Sheet Generator',
			'h1'    => 'CMF spec sheet generator',
			'desc'  => 'Build a colour, material and finish spec sheet for manufacturing. Grain, draft angle, hardness, Ra, gloss, UL94 and UV stability per part. Free, print-ready, no signup.',
			'lede'  => 'Specify colour, material and finish for every part, down to draft angle, Shore hardness, surface roughness and flammability rating, then print the sheet or save it as a PDF. Everything runs in your browser.',
			'css' => <<<'TDT_CMF_SPEC_GENERATOR_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }.tdt-app{
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            line-height: 1.5;
        }.tdt-app .app{
            max-width: 1440px;
            width: 100%;
            background: var(--bg-card);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            display: grid;
            grid-template-columns: 420px 1fr;
            min-height: 85vh;
            max-height: 92vh;
        }.tdt-app .sidebar{
            background: var(--bg-sidebar);
            padding: 32px 24px;
            overflow-y: auto;
            color: var(--text-white);
            display: flex;
            flex-direction: column;
            gap: 28px;
        }.tdt-app .sidebar::-webkit-scrollbar{
            width: 4px;
        }.tdt-app .sidebar::-webkit-scrollbar-track{
            background: rgba(255, 255, 255, 0.05);
        }.tdt-app .sidebar::-webkit-scrollbar-thumb{
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }.tdt-app .sidebar-header{
            display: flex;
            align-items: center;
            gap: 12px;
        }.tdt-app .sidebar-header .logo{
            width: 40px;
            height: 40px;
            background: var(--accent);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            color: #fff;
            flex-shrink: 0;
        }.tdt-app .sidebar-header h1{
            font-size: 20px;
            font-weight: 600;
            letter-spacing: -0.3px;
        }.tdt-app .sidebar-header h1 span{
            color: var(--accent);
        }.tdt-app .sidebar-sub{
            font-size: 13px;
            color: rgba(255, 255, 255, 0.5);
            margin-top: -8px;
            font-weight: 400;
        }.tdt-app .form-group{
            display: flex;
            flex-direction: column;
            gap: 4px;
        }.tdt-app .form-group label{
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255, 255, 255, 0.6);
        }.tdt-app .form-group input, .tdt-app .form-group select, .tdt-app .form-group textarea{
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            color: var(--text-white);
            transition: var(--transition);
            outline: none;
            width: 100%;
        }.tdt-app .form-group input:focus, .tdt-app .form-group select:focus, .tdt-app .form-group textarea:focus{
            border-color: var(--accent);
            background: rgba(255, 255, 255, 0.1);
            box-shadow: 0 0 0 3px rgba(79, 110, 247, 0.2);
        }.tdt-app .form-group input::placeholder, .tdt-app .form-group textarea::placeholder{
            color: rgba(255, 255, 255, 0.3);
        }.tdt-app .form-group select option{
            background: var(--bg-sidebar);
            color: var(--text-white);
        }.tdt-app .form-group textarea{
            resize: vertical;
            min-height: 44px;
        }.tdt-app .form-row{
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }.tdt-app .color-picker-wrapper{
            display: flex;
            align-items: center;
            gap: 12px;
        }.tdt-app .color-picker-wrapper input[type="color"]{
            width: 44px;
            height: 44px;
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--radius-sm);
            padding: 2px;
            background: transparent;
            cursor: pointer;
            flex-shrink: 0;
        }.tdt-app .color-picker-wrapper input[type="color"]::-webkit-color-swatch-wrapper{
            padding: 0;
        }.tdt-app .color-picker-wrapper input[type="color"]::-webkit-color-swatch{
            border: none;
            border-radius: 4px;
        }.tdt-app .color-hex{
            font-size: 13px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.6);
            font-family: monospace;
        }.tdt-app .advanced-details{
            margin-top: 8px;
        }.tdt-app .advanced-details summary{
            font-size: 12px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.5);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
            padding: 6px 0;
            transition: var(--transition);
        }.tdt-app .advanced-details summary:hover{
            color: rgba(255, 255, 255, 0.8);
        }.tdt-app .advanced-details summary::-webkit-details-marker{
            color: rgba(255, 255, 255, 0.3);
        }.tdt-app .advanced-grid{
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }.tdt-app .advanced-grid .form-group label{
            font-size: 10px;
            color: rgba(255, 255, 255, 0.4);
        }.tdt-app .advanced-grid .form-group input{
            padding: 6px 10px;
            font-size: 12px;
        }.tdt-app .btn{
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 20px;
            border: none;
            border-radius: var(--radius-sm);
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }.tdt-app .btn-primary{
            background: var(--accent);
            color: #fff;
        }.tdt-app .btn-primary:hover{
            background: var(--accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(79, 110, 247, 0.35);
        }.tdt-app .btn-secondary{
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-white);
        }.tdt-app .btn-secondary:hover{
            background: rgba(255, 255, 255, 0.15);
        }.tdt-app .btn-danger{
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
        }.tdt-app .btn-danger:hover{
            background: rgba(239, 68, 68, 0.25);
        }.tdt-app .btn-success{
            background: #10b981;
            color: #fff;
        }.tdt-app .btn-success:hover{
            background: #059669;
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(16, 185, 129, 0.35);
        }.tdt-app .btn-outline{
            background: transparent;
            color: var(--text-white);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }.tdt-app .btn-outline:hover{
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.25);
        }.tdt-app .btn-block{
            width: 100%;
            justify-content: center;
        }.tdt-app .btn-sm{
            padding: 6px 12px;
            font-size: 12px;
        }.tdt-app .btn-icon{
            padding: 6px 10px;
            font-size: 16px;
            line-height: 1;
        }.tdt-app .entries-section{
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
        }.tdt-app .entries-header{
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }.tdt-app .entries-header h3{
            font-size: 14px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.8);
            letter-spacing: 0.3px;
        }.tdt-app .entries-header .count{
            font-size: 12px;
            background: rgba(255, 255, 255, 0.08);
            padding: 2px 10px;
            border-radius: 20px;
            color: rgba(255, 255, 255, 0.6);
        }.tdt-app .entries-list{
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding-right: 4px;
        }.tdt-app .entries-list::-webkit-scrollbar{
            width: 3px;
        }.tdt-app .entries-list::-webkit-scrollbar-thumb{
            background: rgba(255, 255, 255, 0.15);
            border-radius: 4px;
        }.tdt-app .entry-item{
            background: rgba(255, 255, 255, 0.05);
            border-radius: var(--radius-sm);
            padding: 12px 14px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: var(--transition);
            border: 1px solid transparent;
        }.tdt-app .entry-item:hover{
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.05);
        }.tdt-app .entry-swatch{
            width: 28px;
            height: 28px;
            border-radius: 6px;
            flex-shrink: 0;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }.tdt-app .entry-info{
            flex: 1;
            min-width: 0;
        }.tdt-app .entry-info .name{
            font-size: 14px;
            font-weight: 500;
            color: var(--text-white);
        }.tdt-app .entry-info .details{
            font-size: 12px;
            color: rgba(255, 255, 255, 0.4);
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }.tdt-app .entry-info .details span{
            display: flex;
            align-items: center;
            gap: 4px;
        }.tdt-app .entry-info .details .dot{
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }.tdt-app .entry-actions{
            display: flex;
            gap: 4px;
            flex-shrink: 0;
        }.tdt-app .entry-actions button{
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.3);
            cursor: pointer;
            padding: 4px 6px;
            border-radius: 4px;
            transition: var(--transition);
            font-size: 14px;
        }.tdt-app .entry-actions button:hover{
            color: rgba(255, 255, 255, 0.8);
            background: rgba(255, 255, 255, 0.05);
        }.tdt-app .entry-actions .delete-btn:hover{
            color: #f87171;
            background: rgba(239, 68, 68, 0.15);
        }.tdt-app .badge-advanced{
            font-size: 9px;
            background: var(--accent);
            color: #fff;
            padding: 1px 8px;
            border-radius: 12px;
            margin-left: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.7;
        }.tdt-app .empty-state{
            text-align: center;
            padding: 40px 20px;
            color: rgba(255, 255, 255, 0.25);
        }.tdt-app .empty-state .icon{
            font-size: 36px;
            margin-bottom: 8px;
            opacity: 0.4;
        }.tdt-app .empty-state p{
            font-size: 14px;
        }.tdt-app .main-panel{
            padding: 32px 40px;
            overflow-y: auto;
            background: var(--bg-primary);
            display: flex;
            flex-direction: column;
        }.tdt-app .main-panel::-webkit-scrollbar{
            width: 6px;
        }.tdt-app .main-panel::-webkit-scrollbar-thumb{
            background: #d0d5e0;
            border-radius: 4px;
        }.tdt-app .panel-header{
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }.tdt-app .panel-header h2{
            font-size: 22px;
            font-weight: 600;
            letter-spacing: -0.3px;
            color: var(--text-primary);
        }.tdt-app .panel-header .actions{
            display: flex;
            gap: 10px;
        }.tdt-app .panel-header .actions .btn{
            font-size: 13px;
        }.tdt-app .spec-sheet{
            background: #ffffff;
            border-radius: var(--radius);
            padding: 32px 36px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            flex: 1;
            min-height: 400px;
            transition: all 0.3s ease;
        }.tdt-app .spec-sheet.empty{
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
            text-align: center;
        }.tdt-app .spec-sheet.empty .big-icon{
            font-size: 56px;
            opacity: 0.3;
            margin-bottom: 16px;
        }.tdt-app .spec-sheet.empty h3{
            font-size: 18px;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 4px;
        }.tdt-app .spec-sheet.empty p{
            font-size: 14px;
            max-width: 340px;
        }.tdt-app .spec-header{
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 24px;
            border-bottom: 2px solid var(--bg-primary);
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 16px;
        }.tdt-app .spec-header .title-group h1{
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: var(--text-primary);
        }.tdt-app .spec-header .title-group .sub{
            font-size: 14px;
            color: var(--text-light);
            margin-top: 2px;
        }.tdt-app .spec-header .meta-group{
            text-align: right;
            font-size: 13px;
            color: var(--text-secondary);
            line-height: 1.7;
        }.tdt-app .spec-header .meta-group strong{
            color: var(--text-primary);
            font-weight: 600;
        }.tdt-app .table-scroll{
            overflow-x: auto;
            width: 100%;
            margin-bottom: 20px;
        }.tdt-app .spec-table{
            min-width: 1200px;
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }.tdt-app .spec-table thead{
            background: var(--bg-primary);
        }.tdt-app .spec-table thead th{
            text-align: left;
            padding: 10px 12px;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: var(--text-secondary);
            border-bottom: 2px solid var(--border);
            white-space: nowrap;
        }.tdt-app .spec-table tbody td{
            padding: 10px 12px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
            color: var(--text-primary);
            white-space: nowrap;
        }.tdt-app .spec-table tbody tr:last-child td{
            border-bottom: none;
        }.tdt-app .spec-table .swatch-cell{
            display: flex;
            align-items: center;
            gap: 8px;
        }.tdt-app .spec-table .swatch-cell .swatch{
            width: 24px;
            height: 24px;
            border-radius: 4px;
            border: 1px solid var(--border);
            flex-shrink: 0;
        }.tdt-app .spec-table .swatch-cell .hex{
            font-size: 11px;
            font-family: monospace;
            color: var(--text-light);
        }.tdt-app .spec-table .material-badge{
            display: inline-block;
            padding: 2px 10px;
            background: var(--accent-light);
            color: var(--accent);
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }.tdt-app .spec-footer{
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: var(--text-light);
            flex-wrap: wrap;
            gap: 8px;
        }.tdt-app .spec-footer .notes{
            color: var(--text-secondary);
            max-width: 60%;
        }

        
        @media print {.tdt-app{
                padding: 0;
                background: #fff;
                display: block;
            }.tdt-app .app{
                display: block;
                max-height: none;
                min-height: auto;
                border-radius: 0;
                box-shadow: none;
            }.tdt-app .sidebar{
                display: none !important;
            }.tdt-app .main-panel{
                padding: 20px 32px;
                background: #fff;
                overflow: visible;
            }.tdt-app .panel-header .actions{
                display: none !important;
            }.tdt-app .spec-sheet{
                padding: 0;
                box-shadow: none;
                border-radius: 0;
                min-height: auto;
            }.tdt-app .spec-sheet.empty{
                display: none !important;
            }.tdt-app .spec-table thead{
                background: #f4f6fa !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }.tdt-app .spec-table .swatch-cell .swatch{
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }.tdt-app .spec-table .material-badge{
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }.tdt-app .entry-swatch{
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }.tdt-app .btn{
                display: none !important;
            }.tdt-app .panel-header h2{
                font-size: 18px;
            }.tdt-app .spec-header .title-group h1{
                font-size: 22px;
            }.tdt-app .spec-table{
                min-width: 100%;
            }
        }

        
        @media (max-width: 1024px) {.tdt-app .app{
                grid-template-columns: 1fr;
                max-height: none;
                min-height: auto;
            }.tdt-app .sidebar{
                max-height: 500px;
                overflow-y: auto;
            }.tdt-app .main-panel{
                padding: 24px;
            }.tdt-app .spec-sheet{
                padding: 24px;
            }.tdt-app .advanced-grid{
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 600px) {.tdt-app{
                padding: 12px;
            }.tdt-app .app{
                border-radius: var(--radius-sm);
            }.tdt-app .sidebar{
                padding: 20px 16px;
            }.tdt-app .form-row{
                grid-template-columns: 1fr;
            }.tdt-app .advanced-grid{
                grid-template-columns: 1fr;
            }.tdt-app .main-panel{
                padding: 16px;
            }.tdt-app .spec-sheet{
                padding: 16px;
            }.tdt-app .spec-header{
                flex-direction: column;
                align-items: flex-start;
            }.tdt-app .spec-header .meta-group{
                text-align: left;
                width: 100%;
            }.tdt-app .panel-header{
                flex-direction: column;
                align-items: flex-start;
            }.tdt-app .panel-header .actions{
                width: 100%;
                flex-wrap: wrap;
            }.tdt-app .panel-header .actions .btn{
                flex: 1;
                justify-content: center;
            }.tdt-app .spec-table thead th, .tdt-app .spec-table tbody td{
                padding: 8px 10px;
                font-size: 12px;
            }.tdt-app .spec-table .swatch-cell .swatch{
                width: 18px;
                height: 18px;
            }.tdt-app .entries-header{
                flex-wrap: wrap;
            }.tdt-app .table-scroll{ overflow-x: visible; }.tdt-app .spec-table{ display: block; min-width: 0; width: 100%; }.tdt-app .spec-table thead{ display: none; }.tdt-app .spec-table tbody{ display: block; }.tdt-app .spec-table tbody tr{
                display: block;
                margin-bottom: 12px;
                padding: 12px 14px;
                border: 1px solid var(--border);
                border-radius: 10px;
                background: var(--bg-primary);
            }.tdt-app .spec-table tbody tr:last-child{ margin-bottom: 0; }.tdt-app .spec-table tbody td{
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 8px 0;
                border-bottom: 1px solid var(--border);
                white-space: normal;
            }.tdt-app .spec-table tbody td:last-child{ border-bottom: none; padding-bottom: 0; }.tdt-app .spec-table tbody td::before{
                content: attr(data-label);
                flex: 0 0 auto;
                font-size: 11px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: .3px;
                color: var(--text-secondary);
            }.tdt-app .spec-table tbody td .cell-input{
                flex: 1 1 auto;
                min-width: 0;
                text-align: right;
            }.tdt-app .spec-table tbody td[data-label="Color"] .swatch-cell{
                flex: 1 1 auto;
                justify-content: flex-end;
                min-width: 0;
            }.tdt-app .spec-table tbody td[data-label="Color"] .cell-input.hex, .tdt-app .spec-table tbody td[data-label="Color"] .cell-input.pantone-cell{
                width: 64px;
                flex: 0 0 auto;
            }.tdt-app .spec-table tbody td.row-actions{
                justify-content: center;
                gap: 8px;
                padding-top: 12px;
            }.tdt-app .spec-table tbody td.row-actions::before{ content: none; }.tdt-app .spec-table tbody td.row-actions button{
                min-width: 40px;
                min-height: 40px;
                font-size: 16px;
            }
        }

        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-6px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }.tdt-app .entry-item{
            animation: slideIn 0.2s ease forwards;
        }.tdt-app .toast{
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: var(--bg-sidebar);
            color: var(--text-white);
            padding: 14px 24px;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            opacity: 0;
            transform: translateY(16px);
            transition: all 0.3s ease;
            z-index: 999;
            pointer-events: none;
        }.tdt-app .toast.show{
            opacity: 1;
            transform: translateY(0);
        }.tdt-app .toast.success{
            border-left: 4px solid #10b981;
        }.tdt-app .toast.error{
            border-left: 4px solid #ef4444;
        }
    
/* Tool-specific tokens the site does not define, scoped to the wrapper. */
.tdt-app{
  --accent2:#4f6fff;
  --green:var(--free);
  --red:#B42318;
  --sidebar-w:100%;
  --angle:90deg;
  --anim-speed:6s;
}
:root[data-theme="dark"] .tdt-app{
  --accent2:#9DB4FF;
  --green:#4ADE80;
  --red:#FF6B6B;
}

/* These are authored as full-viewport apps: html/body carry height:100% and
   overflow:hidden, and inner panels use 100vh. That has to be undone here, but
   the first attempt over-corrected: a fixed height plus overflow:hidden — and
   `contain:paint`, which clips as well — meant anything taller than the box was
   cut off and unreachable. Whole panels were hidden below the fold of a box
   that could not scroll.

   So the app now sizes to its content and clips nothing. min-height still
   reserves space before the JS runs, which is what keeps CLS down, but it is a
   floor rather than a ceiling.

   `isolation:isolate` gives the stacking context that keeps the tools' own
   z-index values from fighting the site header, without the clipping that
   `contain:paint` brought with it. */
.tdt-app{
  position:relative;
  isolation:isolate;
  min-height:clamp(520px, 62vh, 760px);
  height:auto;
  overflow:visible;
  contain:none;
  /* Sized to the CONTAINER, never the viewport. The old
     `min(100vw - gutters, --max)` measured against the viewport while the page
     content sits in a WordPress is-layout-constrained wrapper, so the tool and
     the text around it were different widths and their edges never lined up.
     100vw also counts the scrollbar, which is what produced the horizontal
     scroll on a page tall enough to have one. */
  width:100%;
  max-width:100%;
  margin-inline:0;
  /* Clear the sticky header when jumped to, and give the tool real air above
     it rather than sitting tight under the menu bar. */
  margin-block:var(--s-7) var(--s-8);
  scroll-margin-top:96px;
  /* A much lighter capsule. The heavy glass panel plus border plus shadow read
     as a window bolted onto the page; the tool should feel like part of it. */
  background:transparent;
  border:none;
  border-radius:0;
  box-shadow:none;
  backdrop-filter:none;
  -webkit-backdrop-filter:none;
}

/* Their 100vh panels expand to fit instead of scrolling inside a fixed box. */
.tdt-app .app,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area{
  height:auto !important;
  max-height:none !important;
  min-height:0;
  overflow:visible !important;
}
.tdt-app .app{
  width:100%;
  max-width:100%;
  align-items:stretch;
  gap:var(--s-5);
}

/* Flex and grid children default to min-width:auto, which refuses to shrink
   below their content — the usual cause of horizontal overflow in a flex
   layout. This lets every panel shrink to the available width instead of
   pushing the page sideways. */
.tdt-app .app > *,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area,
.tdt-app .gg-container,
.tdt-app .gg-container > *{
  min-width:0;
  max-width:100%;
}

/* Anything genuinely wider than the column — a code block, a wide table —
   scrolls inside its own box rather than the page. */
.tdt-app pre,
.tdt-app code,
.tdt-app .gg-export-box,
.tdt-app table{ max-width:100%; overflow-x:auto; }

/* Dialogs shipped at fixed 560-640px, which overflows a 360px phone. Cap them
   to the viewport with a gutter either side. */
.tdt-app .modal,
.tdt-app .modal-content,
.tdt-app [role="dialog"]{
  max-width:min(100% - (2 * var(--s-4)), 640px);
  box-sizing:border-box;
}

/* Canvases and SVGs should never force the layout wider than its column. */
.tdt-app canvas,
.tdt-app svg,
.tdt-app img{ max-width:100%; }

/* Air. The panels sat flush against each other inside the old box; now they
   are separate surfaces with room to breathe. */
/* ONE rule for the panel surface across all three tools. The gradient tool's
   sections are listed here rather than styled separately, so "same design
   language" is guaranteed by construction instead of by keeping two sets of
   values in sync by hand. */
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .controls-card,
.tdt-app .gg-controls-section,
.tdt-app .gg-preview-section{
  background:var(--paper);
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  box-shadow:var(--shadow);
  padding:var(--s-6);
}
.tdt-app .sidebar{ border-right:1px solid var(--line) !important; }
.tdt-app .wheel-panel{ padding:var(--s-7) var(--s-5); }

/* The wheel is the hero control and shipped at a fixed 320px.

   The first attempt used clamp(300px, 44vmin, 520px), but vmin is measured
   against the VIEWPORT, not the panel the wheel sits in — so on a normal
   window it resolved to about 300px and the wheel never grew, leaving most
   of the canvas empty above and below it.

   Sized against the panel instead: 92% of the available width, capped so it
   stays sensible on a very wide screen. aspect-ratio keeps it circular
   without needing a matching height.

   The 760px width cap doubles as a height cap (aspect-ratio 1/1), which on
   a short-but-wide viewport — 1440x900 is a common laptop size — pushed
   the bottom of the wheel ~380px below the fold. 74vh holds it to roughly
   three quarters of the visible window on screens that short, while doing
   nothing on anything taller: at 1080px height 74vh is already past 760,
   so the width-driven cap keeps winning there. */
.tdt-app .wheel-container{
  width:min(92%, 760px, 74vh) !important;
  height:auto !important;
  aspect-ratio:1 / 1;
  max-width:100%;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The wheel panel gets the leftover height, so centre the wheel in it and
   stop the padding eating the space the wheel could be using. */
.tdt-app .wheel-panel{
  padding:var(--s-4) !important;
  justify-content:center;
}

/* The palette strip was a fixed 80px, which reads as an afterthought under a
   large wheel. Taller, so the colours are actually judgeable, and the hex
   labels get room to breathe. */
.tdt-app .palette-strip{
  height:clamp(104px, 13vh, 148px) !important;
  flex-shrink:0;
}
.tdt-app .palette-strip .swatch-hex,
.tdt-app .palette-strip [class*="hex"]{
  font-size:var(--fs-xs);
  font-family:var(--font-mono);
}

/* Four tabs did not fit the rail, so "Export" was clipped. Let them shrink
   and wrap rather than overflow. */
.tdt-app .tabs{
  flex-wrap:wrap;
  overflow-x:visible;
  padding:0 var(--s-4);
}
.tdt-app .tab{
  padding:var(--s-3) var(--s-2) !important;
  white-space:nowrap;
}

/* The rails were hard 380-400px, which starved the main panel. */
.tdt-app .sidebar{
  width:clamp(320px, 30%, 420px) !important;
  min-width:0 !important;
}
.tdt-app .main-panel,
.tdt-app .preview-area{ min-width:0; }
.tdt-app--gradient-generator .preview-area{ height:min(40vh, 380px) !important; }

@media(max-width:900px){
  .tdt-app{ min-height:0; margin-block:var(--s-5) var(--s-6); }
  .tdt-app .app{ flex-direction:column; }
  .tdt-app .sidebar{ width:100% !important; }
  .tdt-app .wheel-container{
    width:min(86%, 360px) !important;
    height:auto !important;
  }
  /* 44px is the accessibility floor for touch targets. */
  .tdt-app button,
  .tdt-app .tab{ min-height:44px; }
}

/* ==========================================================================
   SHARED TOOL LAYOUT
   Appended to every tool by build.py, after the tool's own scoped CSS and
   before its per-tool _enhance.css — so it overrides the original authors'
   layout decisions, and a tool that genuinely needs to differ can still say
   so last.

   The five tools were written by different people to different assumptions.
   Measured at 1440px before this file existed:

     tool                shell   rail        canvas   container
     colour wheel        flex    365          827      1216
     contrast checker    flex    365          827      1216
     gradient            grid    341          771      1216
     CMF spec sheet      grid    320 (!)     1006      1392
     invoice             grid    684          684      1392

   Three different container widths, four different rail widths, two shell
   mechanisms, and collapse breakpoints at 900px and 1024px — so at ~1000px
   the CMF sheet was stacked while the others were still side by side. This
   normalises all of it.

   What is deliberately NOT normalised: the invoice tool stays a 50/50 split.
   Its left pane is a full form and its right pane is a document, not a
   control rail and a canvas. Forcing it into a 300px rail would be
   consistency at the cost of usability. It shares every other token.
   ========================================================================== */

.tdt-app{
  /* One rail width, fluid between a comfortable minimum and a sensible cap.
     The percentage keeps it proportional on very wide screens without ever
     letting controls dominate the canvas. */
  --tool-rail:clamp(284px, 26%, 368px);
  --tool-gap:0px;
  --tool-pad:var(--s-5);

  /* One container width, matching the site's own content column (--max) so
     the tool's edges line up with the header pill, the cross-tool nav and
     the copy below it. Two of the five were running 176px wider than
     everything else on the page. */
  width:100%;
  /* 1376px, not --max (1440) — the net width after --max's own 64px desktop
     gutter pair, same relationship as before at the old 1280/1216 pair.
     The three Elementor-built tool pages sit inside a container that
     already subtracts that gutter, so they render at 1376 no matter what
     is set here; matching the number makes this a no-op on those pages and
     keeps the two ordinary WP pages on the same edge instead of running
     wider. If --max (snippet_css_v2.php) ever changes again, this number
     has to move with it — nothing derives it automatically. */
  max-width:1376px;
  margin-inline:auto;

  /* An alias, not a duplicate. gradient_generator_enhance.css needs to point
     its own --accent at the site's --accent, but writing that directly as
     `--accent:var(--accent)` on the same selector that already redefines
     --accent is a self-reference — CSS treats it as a cycle and the whole
     chain resolves to nothing, which is exactly what was happening (see
     that file's comment). Captured here, one level up, where --accent is
     still unambiguously the site's own inherited value, so anything below
     can reach it under a name nothing else redefines. */
  --tdt-site-accent:var(--accent);
}

/* --------------------------------------------------------------- shells --
   .app covers the wheel, the contrast checker and the CMF sheet.
   minmax(0,1fr) on the canvas is load-bearing: a grid track defaults to
   min-content, so a wide table or a long unbroken string inside the canvas
   would otherwise push the whole shell past its container instead of
   scrolling inside its own box. */
.tdt-app .app{
  display:grid !important;
  grid-template-columns:var(--tool-rail) minmax(0,1fr) !important;
  flex-direction:row;
  width:100%; max-width:100%;
  height:auto; min-height:0; max-height:none;
  align-items:stretch;
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  background:var(--paper);
  overflow:hidden;
}

/* The rail: same surface and same divider in every tool. */
.tdt-app .app > .sidebar{
  width:auto; min-width:0; max-width:none;
  height:auto; max-height:none;
  background:var(--paper);
  border-right:1px solid var(--line);
  overflow:visible;
}

/* The canvas. min-height stops it collapsing shorter than the rail and
   leaving a ragged empty panel beside a tall column of controls. */
.tdt-app .app > .main-panel{
  min-width:0; width:auto;
  height:auto; max-height:none;
  min-height:520px;
  overflow:visible;
}

/* ------------------------------------------------------------- controls --
   Fields and controls inherit the site's form language rather than each
   tool's own, so a slider in the gradient tool and a slider in the wheel
   look like the same control. */
.tdt-app input[type="text"],
.tdt-app input[type="email"],
.tdt-app input[type="number"],
.tdt-app input[type="tel"],
.tdt-app input[type="date"],
.tdt-app input[type="search"],
.tdt-app select,
.tdt-app textarea{
  font-family:var(--font-sans);
  border-radius:var(--r-sm);
}

/* --------------------------------------------------------- canvas header --
   The primary export action lived in a different place in every tool: a
   sidebar tab (wheel, gradient), a row above the document (invoice), a row
   above the generated table (CMF) — and nowhere at all on the contrast
   checker, which only had per-value Copy buttons. One slot now: a header
   strip at the top of the canvas, title on the left, the export action on
   the right, same button in every tool regardless of what it triggers
   underneath. CMF and invoice already had a row roughly this shape, so
   they get this class added to their own markup rather than a new one.

   !important throughout: the gradient tool resets every descendant of its
   wrapper with `#wp-gradient-tool-wrapper * { margin:0; padding:0; }` — an
   ID selector, which outranks any number of classes regardless of source
   order. Without !important this class rendered as an unpadded, colourless
   sliver of text on that one tool while looking correct on the other four. */
.tdt-app .tdt-canvas-header{
  display:flex !important; align-items:center !important; justify-content:space-between !important;
  flex-wrap:wrap; gap:var(--s-3) !important;
  padding-bottom:var(--s-4) !important; margin-bottom:var(--s-4) !important;
  border-bottom:1px solid var(--line) !important;
}
.tdt-app .tdt-canvas-header__title{
  font-weight:var(--fw-semi); font-size:var(--fs-sm) !important; color:var(--ink) !important;
}
.tdt-app .tdt-canvas-header__actions{ display:flex !important; gap:var(--s-2) !important; flex-wrap:wrap; }
.tdt-app .tdt-export-btn{
  display:inline-flex !important; align-items:center !important; gap:6px !important;
  padding:var(--s-2) var(--s-4) !important; border-radius:var(--r-sm) !important;
  background:var(--accent) !important; color:var(--accent-ink) !important; border:1px solid transparent !important;
  font-weight:var(--fw-medium) !important; font-size:var(--fs-sm) !important; font-family:var(--font-sans);
  cursor:pointer; line-height:1.2; text-decoration:none;
}
.tdt-app .tdt-export-btn:hover{ filter:brightness(1.08); }
.tdt-app .tdt-export-btn:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

/* Responsive behaviour lives in shared_tool_responsive.css, which build.py
   appends AFTER each tool's _enhance.css. It has to load last: the enhance
   files set field heights and borders unconditionally, so a media query
   placed before them loses on source order even though it is more specific
   about when it applies. */

/* CMF Spec Generator — design-language adaptation.
 *
 * This tool differs from the first three: they were authored against this
 * site's tokens, so build.py could simply strip their :root block. This one
 * ships its own vocabulary (--bg-sidebar, --text-white, --border …), and
 * scope_css() strips custom properties out of :root — so every var() would
 * resolve to nothing and the tool would render unstyled. They are redefined
 * here in terms of the site's tokens instead of being deleted.
 *
 * The visible change is the sidebar. The tool ships a dark navy panel; the
 * colour wheel and contrast checker both use --paper with a --line edge, in
 * both themes. Matching that is the point of the exercise, but it means every
 * rgba(255,255,255,…) in the original — which assumed a dark panel — becomes
 * invisible and has to be restated. Behaviour is untouched throughout.
 */

.tdt-app{
  /* Surfaces */
  --bg-primary:   var(--canvas);
  --bg-card:      var(--paper);
  --bg-sidebar:   var(--paper);
  --preview-bg:   var(--paper);

  /* Type */
  --text-primary:   var(--ink);
  --text-secondary: var(--ink-2);
  --text-light:     var(--sub);
  --text-white:     var(--ink);   /* named for a dark panel that is now light */

  /* Interaction */
  --accent-hover: var(--accent2);
  --accent-light: rgba(36,84,255,.10);
  --border:       var(--line);

  --shadow:     0 8px 30px rgba(23,23,23,.08);
  --radius:     var(--r-lg);
  --radius-sm:  var(--r-sm);
  --transition: .25s ease;
}

/* ── Shell ────────────────────────────────────────────────────────────────
   Authored as a centred full-viewport app: body is a flex centring context,
   .app is min-height:85vh/max-height:92vh. Inside a page that produces a box
   that cannot grow and clips its own content — the exact failure the first
   three tools hit. */
.tdt-app{ display:block; padding:0; background:transparent; min-height:0; height:auto; }
/* Shell geometry now comes from shared_tool_layout.css so all five tools
   share one rail width and one breakpoint. Only the CMF-specific bit stays:
   this rail is a long form, so it gets the wider end of the shared range. */
.tdt-app{ --tool-rail:clamp(300px, 27%, 372px); }

/* ── Sidebar: light panel, matching the other tools ─────────────────────── */
.tdt-app .sidebar{
  background:var(--paper); color:var(--ink);
  border-right:1px solid var(--line);
  padding:var(--s-5) var(--s-5) var(--s-6);
  max-height:none; overflow-y:visible; gap:var(--s-6);
}
.tdt-app .sidebar::-webkit-scrollbar-track{ background:transparent; }
.tdt-app .sidebar::-webkit-scrollbar-thumb{ background:var(--line); }

.tdt-app .sidebar-header .logo{ background:var(--accent); border-radius:var(--r-sm); }
/* The tool's own top-level heading is stripped at build time so the page keeps
   exactly one. That left a bare logo square sitting on top of .sidebar-sub,
   which carries margin-top:-8px to tuck under a heading that no longer
   existed. The title is a div in the markup now, so the header reads as a
   header again.

   Note: no literal heading tags in these comments. This file is emitted inside
   a style block, and a literal one made every HTML-regex heading count on the
   page report two — including this project's own SEO audit. */
.tdt-app .sidebar-title{
  font-family:var(--font-display); font-size:var(--fs-lg);
  font-weight:var(--fw-bold); letter-spacing:var(--ls-heading); color:var(--ink);
  line-height:var(--lh-heading);
}
.tdt-app .sidebar-title span{ color:var(--accent); }
.tdt-app .sidebar-sub{ color:var(--sub); font-size:var(--fs-sm); margin-top:4px; }

/* Section label — was an inline rgba(255,255,255,.7) that no stylesheet could
   override without !important; it is a class in the markup now. */
.tdt-app .sidebar-section-label{
  font-size:var(--fs-2xs); font-weight:var(--fw-semi);
  letter-spacing:var(--ls-caps); text-transform:uppercase; color:var(--faint);
}

/* ── Form controls ──────────────────────────────────────────────────────── */
.tdt-app .form-group label{
  font-size:var(--fs-2xs); font-weight:var(--fw-semi);
  letter-spacing:var(--ls-caps); color:var(--faint);
}
.tdt-app .form-group input,
.tdt-app .form-group select,
.tdt-app .form-group textarea{
  background:var(--wash); border:1px solid var(--control-line);
  color:var(--ink); font-family:var(--font-sans); font-size:var(--fs-sm);
  border-radius:var(--r-sm); min-height:40px;
}
.tdt-app .form-group input:focus,
.tdt-app .form-group select:focus,
.tdt-app .form-group textarea:focus{
  border-color:var(--accent); background:var(--paper);
  box-shadow:0 0 0 3px rgba(36,84,255,.12);
}
.tdt-app .form-group input::placeholder,
.tdt-app .form-group textarea::placeholder{ color:var(--faint); }
.tdt-app .form-group select option{ background:var(--paper); color:var(--ink); }

.tdt-app .color-picker-wrapper input[type="color"]{
  border:1px solid var(--control-line); border-radius:var(--r-sm);
}
.tdt-app .color-hex{ color:var(--sub); font-family:var(--font-mono,ui-monospace,monospace); }

.tdt-app .advanced-details summary{ color:var(--sub); font-size:var(--fs-2xs);
  letter-spacing:var(--ls-caps); }
.tdt-app .advanced-details summary:hover{ color:var(--ink); }
.tdt-app .advanced-grid{ border-top:1px solid var(--line); }
.tdt-app .advanced-grid .form-group label{ color:var(--faint); }

/* ── Buttons ────────────────────────────────────────────────────────────── */
.tdt-app .btn{ font-family:var(--font-sans); font-weight:var(--fw-semi);
  border-radius:var(--r-sm); min-height:44px; }
/* Not #fff: --accent is a light blue in dark mode, where white text on it
   measures 2.62:1. --accent-ink is defined per theme for exactly this. */
.tdt-app .btn-primary{ background:var(--accent); color:var(--accent-ink); }
.tdt-app .btn-primary:hover{ background:var(--accent2); box-shadow:none; }
.tdt-app .btn-secondary{ background:var(--wash); color:var(--ink);
  border:1px solid var(--control-line); }
.tdt-app .btn-secondary:hover{ background:var(--paper); }
.tdt-app .btn-outline{ color:var(--ink); border:1px solid var(--control-line); }
.tdt-app .btn-outline:hover{ background:var(--wash); border-color:var(--ink); }
.tdt-app .btn-danger{ background:rgba(180,35,24,.10); color:var(--red,#B42318); }
.tdt-app .btn-danger:hover{ background:rgba(180,35,24,.18); }
.tdt-app .btn-sm{ min-height:36px; }

/* ── Entries list ───────────────────────────────────────────────────────── */
.tdt-app .entries-header h3{ font-family:var(--font-display); color:var(--ink);
  font-size:var(--fs-sm); font-weight:var(--fw-semi); }
.tdt-app .entries-header .count{ background:var(--wash); color:var(--sub);
  border:1px solid var(--line); }
.tdt-app .entries-list::-webkit-scrollbar-thumb{ background:var(--line); }

.tdt-app .entry-item{ background:var(--wash); border:1px solid var(--line);
  border-radius:var(--r-sm); }
.tdt-app .entry-item:hover{ background:var(--paper); border-color:var(--line-hover); }
.tdt-app .entry-swatch{ border:1px solid var(--control-line); }
.tdt-app .entry-info .name{ color:var(--ink); font-weight:var(--fw-medium); }
.tdt-app .entry-info .details{ color:var(--sub); }
.tdt-app .entry-actions button{ color:var(--sub); min-width:32px; min-height:32px; }
.tdt-app .entry-actions button:hover{ color:var(--ink); background:var(--wash); }
.tdt-app .empty-state{ color:var(--faint); }

/* ── Main panel and spec sheet ──────────────────────────────────────────── */
.tdt-app .main-panel{ background:var(--canvas); padding:var(--s-5);
  overflow:visible; height:auto; }
.tdt-app .panel-header h2{ font-family:var(--font-display); color:var(--ink);
  font-size:var(--fs-lg); font-weight:var(--fw-semi);
  letter-spacing:var(--ls-heading); }

.tdt-app .spec-sheet{ background:var(--paper); border:1px solid var(--line);
  border-radius:var(--r-lg); box-shadow:none; }
.tdt-app .spec-sheet.empty h3{ color:var(--ink-2); }
.tdt-app .spec-sheet.empty p{ color:var(--sub); }

.tdt-app .spec-header{ border-bottom:1px solid var(--line); }
/* The generated document title is an h2, not an h1: the page already carries
   one, and two h1s means neither is unambiguously the page subject. */
.tdt-app .spec-doc-title{ font-family:var(--font-display); font-size:var(--fs-xl);
  font-weight:var(--fw-bold); letter-spacing:var(--ls-heading); color:var(--ink); }
.tdt-app .spec-header .title-group .sub{ color:var(--sub); }
.tdt-app .spec-header .meta-group{ color:var(--ink-2); }
.tdt-app .spec-header .meta-group strong{ color:var(--ink); }

.tdt-app .spec-table thead{ background:var(--wash); }
.tdt-app .spec-table thead th{ color:var(--ink-2); border-bottom:1px solid var(--line); }
.tdt-app .spec-table tbody td{ color:var(--ink); border-bottom:1px solid var(--line); }
.tdt-app .spec-table .swatch-cell .swatch{ border:1px solid var(--control-line); }
.tdt-app .spec-table .swatch-cell .hex{ color:var(--sub); }
.tdt-app .spec-table .material-badge{ background:var(--accent-light); color:var(--accent); }
.tdt-app .spec-footer{ border-top:1px solid var(--line); color:var(--sub); }
.tdt-app .spec-footer .notes{ color:var(--ink-2); }

/* ── Editable spec-sheet cells ───────────────────────────────────────────
   The generated table renders text columns as inputs so the sheet can be
   corrected in place. They are styled to read as table text until focused —
   a grid of visible input boxes would look like a form, not a spec sheet. */
.tdt-app .spec-edit-hint{
  font-size:var(--fs-2xs); color:var(--faint); margin:0 0 var(--s-3);
}
.tdt-app .cell-input{
  width:100%; min-width:90px; font:inherit; font-size:var(--fs-xs);
  color:var(--ink); background:transparent; border:1px solid transparent;
  border-radius:var(--r-sm); padding:5px 7px;
  transition:background .12s, border-color .12s;
}
.tdt-app .cell-input:hover{ background:var(--wash); border-color:var(--line); }
.tdt-app .cell-input:focus{
  outline:none; background:var(--paper); border-color:var(--accent);
  box-shadow:0 0 0 3px rgba(36,84,255,.12);
}
.tdt-app .cell-input--part{ font-weight:var(--fw-semi); min-width:120px; }
.tdt-app .cell-input.hex{ min-width:84px; font-family:var(--font-mono,ui-monospace,monospace); }
/* A hex the swatch cannot parse gets flagged rather than silently ignored. */
.tdt-app .cell-input--invalid{ border-color:var(--red,#B42318); }
.tdt-app .pantone-cell{ min-width:104px; font-size:var(--fs-2xs); color:var(--sub); }
.tdt-app .pantone-cell--empty:not(:focus){ opacity:.55; }

/* ── In-row colour picker ────────────────────────────────────────────────
   Replaces the old static .swatch div: the swatch IS the control now, so a
   colour can be changed after the row exists without retyping a hex. */
.tdt-app .swatch-picker{
  flex:0 0 auto; width:26px; height:26px; padding:0; cursor:pointer;
  border:1px solid var(--control-line); border-radius:var(--r-sm);
  background:transparent;
}
.tdt-app .swatch-picker::-webkit-color-swatch-wrapper{ padding:2px; }
.tdt-app .swatch-picker::-webkit-color-swatch{ border:none; border-radius:3px; }
.tdt-app .swatch-picker::-moz-color-swatch{ border:none; border-radius:3px; }
.tdt-app .swatch-picker:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

/* ── Sheet toolbar above the table ──────────────────────────────────────── */
.tdt-app .spec-toolbar{
  display:flex; align-items:center; justify-content:space-between;
  gap:var(--s-4); flex-wrap:wrap; margin:0 0 var(--s-3);
}
.tdt-app .spec-toolbar .spec-edit-hint{ margin:0; flex:1 1 260px; }
.tdt-app .row-add-btn{
  flex:0 0 auto; font:inherit; font-size:var(--fs-xs); font-weight:var(--fw-semi);
  min-height:36px; padding:0 14px; border-radius:999px; cursor:pointer;
  background:var(--wash); border:1px solid var(--control-line); color:var(--ink);
  transition:background .12s, border-color .12s;
}
.tdt-app .row-add-btn:hover{ background:var(--paper); border-color:var(--ink); }
.tdt-app .row-add-btn:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

/* ── Row actions ────────────────────────────────────────────────────────── */
.tdt-app .spec-table th.actions-head{ text-align:center; }
.tdt-app .spec-table td.row-actions{ white-space:nowrap; text-align:center; }
.tdt-app .row-move,
.tdt-app .row-insert,
.tdt-app .row-delete{
  font:inherit; font-size:var(--fs-xs); line-height:1; cursor:pointer;
  width:28px; height:28px; margin:0 1px; border-radius:var(--r-sm);
  background:var(--wash); border:1px solid var(--line); color:var(--ink-2);
  transition:background .12s, color .12s, border-color .12s;
}
.tdt-app .row-move:hover:not(:disabled),
.tdt-app .row-insert:hover{ background:var(--paper); color:var(--ink); border-color:var(--ink); }
.tdt-app .row-move:disabled{ opacity:.35; cursor:not-allowed; }
.tdt-app .row-delete{ color:var(--red,#B42318); }
.tdt-app .row-delete:hover{ background:rgba(180,35,24,.12); border-color:var(--red,#B42318); }
.tdt-app .row-move:focus-visible,
.tdt-app .row-insert:focus-visible,
.tdt-app .row-delete:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

/* ── Pantone match hint in the sidebar ──────────────────────────────────── */
.tdt-app .pantone-match{
  display:block; margin-top:4px; font-size:var(--fs-2xs); color:var(--free,#076B43);
}
.tdt-app .pantone-match.no-match{ color:var(--faint); }

/* ── Print ────────────────────────────────────────────────────────────────
   The editable inputs and row controls are working UI, not part of the
   document. On paper the cells have to read as plain table text.

   The tool's own @media print (above, in cmf-spec-generator.html) only
   hides ITS sidebar and toolbar — it never touches the site chrome around
   it, so printing showed the whole page with the sheet embedded partway
   down. Same bug and same fix as the invoice tool: hide everything, then
   reveal only the ancestors of .spec-sheet via :has(). */

/* Chrome prints a date/title header and page-number footer by default, in
   the page's own margin area — the "watermark" a user reported on the
   invoice tool's exported PDF, and the same browser behaviour applies
   here. No CSS targets that text directly since it isn't part of the
   document, but with the page margin removed Chrome has nowhere to draw
   it. Firefox/Safari may still show their own regardless — that toggle is
   in the browser's print dialog, not something the page controls. Real
   margin restored as padding on .spec-sheet below. */
@page{ margin:0; }

@media print{
  body *{ display:none !important; }
  body :has(.spec-sheet){ display:block !important; }
  .tdt-app--cmf-spec-generator .spec-sheet,
  .tdt-app--cmf-spec-generator .spec-sheet *{ display:revert !important; }
  .tdt-app--cmf-spec-generator .panel-header{ display:none !important; }
  .tdt-app--cmf-spec-generator .spec-sheet{
    position:static !important; left:auto !important; top:auto !important;
    /* Stands in for the page margin @page{margin:0} above removes. The
       tool's own print CSS zeroes this (cmf-spec-generator.html) on the
       assumption the browser's page margin would provide the border. */
    padding:12mm !important;
  }

  .tdt-app .spec-toolbar,
  .tdt-app .spec-edit-hint,
  .tdt-app .row-add-btn,
  .tdt-app .spec-table th.actions-head,
  .tdt-app .spec-table td.row-actions{ display:none !important; }
  .tdt-app .cell-input{
    border-color:transparent !important; background:transparent !important;
    box-shadow:none !important; padding:0 !important; color:#000 !important;
  }
  .tdt-app .pantone-cell--empty{ display:none !important; }
  /* The picker is a control, but the colour it shows is the specification —
     keep the square, drop the affordance. */
  .tdt-app .swatch-picker{
    -webkit-print-color-adjust:exact !important; print-color-adjust:exact !important;
    cursor:default; border-color:#999 !important;
  }
}
@supports not selector(:has(a)){
  @media print{
    .site-header, .tdt-footer, .tdt-share, .tdt-related-posts,
    .tdt-newsletter, .tdt-consent, .tdt-app-switch, .tdt-toolcopy,
    .tdt-app--cmf-spec-generator .sidebar,
    .tdt-app--cmf-spec-generator .panel-header{ display:none !important; }
    .tdt-app--cmf-spec-generator{ display:block; }
  }
}

/* ── Toast ──────────────────────────────────────────────────────────────── */
.tdt-app .toast{ background:var(--solid); color:var(--solid-ink);
  border-radius:var(--r-sm); font-family:var(--font-sans); }

/* ── Responsive ─────────────────────────────────────────────────────────── */
/* The 1024px collapse that used to live here is gone — the shared layer
   collapses every tool at 920px, so the CMF sheet is no longer stacked on a
   screen where the wheel and the contrast checker are still side by side.

   The divider still needs restating: this file loads after the shared layer,
   and the unconditional `border-right` on .sidebar above was overriding the
   shared stacked-state rule, leaving a stray vertical line down a
   full-width panel. */
@media(max-width:920px){
  .tdt-app .sidebar{ border-right:none; border-bottom:1px solid var(--line); }
}
@media(max-width:640px){
  .tdt-app .sidebar{ padding:var(--s-4); }
  .tdt-app .main-panel{ padding:var(--s-4); }
  /* The spec table is genuinely wide. It scrolls inside its own box; what
     matters is that it never widens the page. */
  .tdt-app .table-scroll{ max-width:100%; overflow-x:auto;
    -webkit-overflow-scrolling:touch; }
}

/* ==========================================================================
   SHARED TOOL RESPONSIVE — appended LAST, after every tool's _enhance.css.

   Why last, and not merged into shared_tool_layout.css: the enhance files
   set things like `.form-group input{ min-height:40px; font-size:13px }`
   with no media query. A breakpoint rule of equal specificity placed before
   them loses on source order, so the phone sizing silently did nothing —
   measured 20 fields under 44px and a 13px font on a 390px viewport even
   though the rules existed.

   Everything here is a floor, not a redesign: a tool may set whatever it
   likes for desktop, but below these widths the ergonomics win.
   ========================================================================== */

/* --------------------------------------------------------------- tablet -- */
@media(max-width:920px){
  /* The collapse itself. One breakpoint for all five, so nothing is stacked
     on a screen where its neighbour is still side by side. !important
     because the base rule it overrides is itself !important — it has to be,
     to beat the tools' own inline-authored layouts. */
  .tdt-app .app,
  .tdt-app .gg-container{
    grid-template-columns:minmax(0,1fr) !important;
  }
  .tdt-app #invoice-tool{
    grid-template-columns:minmax(0,1fr) !important;
  }

  /* Stacked: the rail is now a full-width band, so its right edge would be a
     stray vertical line down the middle of nothing. */
  .tdt-app .app > .sidebar,
  .tdt-app .sidebar{
    border-right:none !important;
    border-bottom:1px solid var(--line) !important;
    max-height:none !important;
    overflow:visible !important;
  }
  .tdt-app .app > .main-panel{ min-height:0 !important; }
}

/* ---------------------------------------------------------------- phone -- */
@media(max-width:640px){
  /* 44px is the tap-target floor; 16px is the point below which iOS Safari
     zooms the whole page when a field is focused, which then leaves the user
     scrolled sideways on a layout that was fine. */
  .tdt-app input:not([type="color"]):not([type="range"]):not([type="checkbox"]):not([type="radio"]),
  .tdt-app select,
  .tdt-app textarea{
    min-height:44px !important;
    font-size:16px !important;
  }

  /* Dense in-table inputs are the exception: forcing 16px there would blow
     the column widths apart. They stay compact but keep the tap height. */
  .tdt-app table input{
    font-size:14px !important;
    min-height:40px !important;
  }

  /* Wide content scrolls inside its own box. The page itself must never
     scroll sideways. */
  .tdt-app .table-scroll,
  .tdt-app #items-table{
    max-width:100%;
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
  }

  /* Panels get their padding back down to something proportional to a
     360-400px screen rather than a desktop rail. */
  .tdt-app .sidebar,
  .tdt-app .main-panel{ padding:var(--s-4) !important; }
}
TDT_CMF_SPEC_GENERATOR_CSS
,
			'html' => <<<'TDT_CMF_SPEC_GENERATOR_HTML'
<div class="app" id="app">

        <!-- ===== SIDEBAR ===== -->
        <aside class="sidebar">
            <div>
                <div class="sidebar-header">
                    <div class="logo">◆</div>
                    <div class="sidebar-title">CMF<span>Spec</span></div>
                </div>
                <div class="sidebar-sub">Color · Material · Finish · Properties</div>
            </div>

            <!-- Project Info -->
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div class="form-group">
                    <label>Project Name</label>
                    <input type="text" id="projectName" placeholder="e.g. Aurora Headphones" value="Premium Office Chair" />
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Client</label>
                        <input type="text" id="client" placeholder="Client name" value="ErgoNomic Designs" />
                    </div>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" id="projectDate" />
                    </div>
                </div>
                <div class="form-group">
                    <label>Designer</label>
                    <input type="text" id="designer" placeholder="Designer name" value="Ana Martinez" />
                </div>
            </div>

            <!-- Add CMF Entry -->
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div class="sidebar-section-label">Add CMF Entry</div>

                <div class="form-group">
                    <label>Part / Component</label>
                    <input type="text" id="partName" placeholder="e.g. Seat Shell, Armrest" />
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Color</label>
                        <div class="color-picker-wrapper">
                            <input type="color" id="partColor" value="#4f6ef7" />
                            <span class="color-hex" id="colorHexDisplay">#4f6ef7</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Material</label>
                        <input type="text" id="partMaterial" list="materialCatalog" placeholder="e.g. Aluminum, Leather" autocomplete="off" />
                        <datalist id="materialCatalog"></datalist>
                    </div>
                </div>

                <div class="form-group">
                    <label>Pantone (optional)</label>
                    <input type="text" id="partPantone" placeholder="e.g. PANTONE 178 C" autocomplete="off" />
                    <span class="pantone-match" id="pantoneMatch" hidden></span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Finish</label>
                        <input type="text" id="partFinish" list="finishCatalog" placeholder="e.g. Matte, Glossy" autocomplete="off" />
                        <datalist id="finishCatalog"></datalist>
                    </div>
                    <div class="form-group">
                        <label>Texture</label>
                        <input type="text" id="partTexture" placeholder="e.g. Smooth, Grain" />
                    </div>
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea id="partNotes" placeholder="Additional details..." rows="1"></textarea>
                </div>

                <!-- Advanced Material Properties -->
                <details class="advanced-details">
                    <summary>Advanced Material Properties</summary>
                    <div class="advanced-grid">
                        <div class="form-group"><label>Grain</label><input type="text" id="matGrain" placeholder="e.g. Fine, Coarse" /></div>
                        <div class="form-group"><label>Draft Angle</label><input type="text" id="matDraftAngle" placeholder="e.g. 1.5°" /></div>
                        <div class="form-group"><label>Hardness</label><input type="text" id="matHardness" placeholder="e.g. Shore 85A" /></div>
                        <div class="form-group"><label>Surface Roughness</label><input type="text" id="matRoughness" placeholder="e.g. Ra 0.8" /></div>
                        <div class="form-group"><label>Treatment</label><input type="text" id="matTreatment" placeholder="e.g. Anodized" /></div>
                        <div class="form-group"><label>Thickness</label><input type="text" id="matThickness" placeholder="e.g. 1.2 mm" /></div>
                        <div class="form-group"><label>Gloss Level</label><input type="text" id="matGloss" placeholder="e.g. 80 GU" /></div>
                        <div class="form-group"><label>Flammability</label><input type="text" id="matFlammability" placeholder="e.g. UL94 V-0" /></div>
                        <div class="form-group"><label>Chem Resistance</label><input type="text" id="matChemRes" placeholder="e.g. Excellent" /></div>
                        <div class="form-group"><label>UV Stability</label><input type="text" id="matUVStab" placeholder="e.g. 1000 hrs" /></div>
                    </div>
                </details>

                <button class="btn btn-primary btn-block" id="addEntryBtn">
                    <span>＋</span> Add Entry
                </button>
            </div>

            <!-- Entries List -->
            <div class="entries-section">
                <div class="entries-header">
                    <h3>Entries</h3>
                    <span class="count" id="entryCount">0</span>
                </div>
                <div class="entries-list" id="entriesList">
                    <div class="empty-state">
                        <div class="icon">📋</div>
                        <p>No entries yet.<br />Add your first CMF specification.</p>
                    </div>
                </div>

                <button class="btn btn-danger btn-block btn-sm" id="clearAllBtn" style="margin-top:12px;">
                    Clear All
                </button>
            </div>
        </aside>

        <!-- ===== MAIN PANEL ===== -->
        <main class="main-panel">
            <div class="panel-header tdt-canvas-header">
                <h2>📄 Spec Sheet Preview</h2>
                <div class="actions tdt-canvas-header__actions">
                    <button class="btn btn-danger btn-sm" id="clearTopBtn">
                        Clear All
                    </button>
                    <button class="btn btn-secondary" id="excelBtn">
                        ⬇ Excel
                    </button>
                    <button class="btn btn-secondary" id="printBtn" style="background:var(--bg-card);color:var(--text-primary);border:1px solid var(--border);">
                        🖨️ Print
                    </button>
                    <button class="btn btn-primary" id="generateBtn">
                        ✦ Generate
                    </button>
                </div>
            </div>

            <div class="spec-sheet empty" id="specSheet">
                <div class="big-icon">📐</div>
                <h3>No CMF Data</h3>
                <p>Add entries in the sidebar and click <strong>Generate</strong> to create a professional spec sheet.</p>
            </div>
        </main>

    </div>

    <!-- Toast -->
    <div class="toast" id="toast"></div>
TDT_CMF_SPEC_GENERATOR_HTML
,
			'js' => <<<'TDT_CMF_SPEC_GENERATOR_JS'
/* Clipboard.
   All three tools call navigator.clipboard.writeText(...) with no .catch(),
   which fails silently. tdtCopy adds three things that matter:

     1. A real fallback. The async API rejects for ordinary reasons — an
        unfocused document, a permissions policy, an insecure context.
     2. Honest reporting. The tools call .then(() => showToast('Copied!')),
        so a shim that merely resolves(false) still claims success. When both
        methods fail this rejects, so the toast does not lie.
     3. A last resort that always works: select the text so the visitor can
        press the shortcut themselves, and say so. */
function tdtCopy(text){
  text = String(text == null ? '' : text);

  function legacy(){
    try{
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly','');
      ta.style.cssText = 'position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var ok = document.execCommand('copy');
      document.body.removeChild(ta);
      return ok;
    }catch(e){ return false; }
  }

  /* An unfocused document is the most common reason writeText rejects. */
  try{ window.focus(); }catch(e){}

  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text)
      .then(function(){ return true; })
      .catch(function(){
        if (legacy()) { return true; }
        return Promise.reject(new Error('clipboard unavailable'));
      });
  }
  if (legacy()) { return Promise.resolve(true); }
  return Promise.reject(new Error('clipboard unavailable'));
}

/* When a copy genuinely cannot happen, select the source text so the visitor
   can copy it by hand, and tell them — rather than showing a success toast
   for something that did not occur. */
window.addEventListener('DOMContentLoaded', function(){
  var app = document.querySelector('.tdt-app');
  if (!app) { return; }
  app.addEventListener('click', function(e){
    var btn = e.target.closest('button');
    if (!btn) { return; }
    var label = (btn.textContent || '').toLowerCase();
    if (label.indexOf('copy') === -1) { return; }
    setTimeout(function(){
      if (!window.__tdtCopyFailed) { return; }
      window.__tdtCopyFailed = false;
      var out = app.querySelector('#ggCssOutput, .gg-export-box, pre, code');
      if (!out) { return; }
      try{
        var r = document.createRange();
        r.selectNodeContents(out);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(r);
      }catch(err){}
    }, 60);
  }, true);
});

/* A detached <a download> click is unreliable in Chrome and a no-op in
   Firefox. The element has to be in the document. */
function tdtDownload(href, filename){
  var a=document.createElement('a');
  a.href=href; a.download=filename; a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){ if(a.parentNode){ a.parentNode.removeChild(a); } }, 0);
}


        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  STATE
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        let entries = [];
        let idCounter = 0;

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  DOM REFS
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        const $ = (sel) => document.querySelector(sel);
        const $$ = (sel) => document.querySelectorAll(sel);

        const projectName = $('#projectName');
        const client = $('#client');
        const projectDate = $('#projectDate');
        const designer = $('#designer');

        const partName = $('#partName');
        const partColor = $('#partColor');
        const colorHexDisplay = $('#colorHexDisplay');
        const partMaterial = $('#partMaterial');
        const materialCatalog = $('#materialCatalog');
        const partPantone = $('#partPantone');
        const pantoneMatch = $('#pantoneMatch');
        const partFinish = $('#partFinish');
        const partTexture = $('#partTexture');
        const partNotes = $('#partNotes');

        // Advanced fields
        const matGrain = $('#matGrain');
        const matDraftAngle = $('#matDraftAngle');
        const matHardness = $('#matHardness');
        const matRoughness = $('#matRoughness');
        const matTreatment = $('#matTreatment');
        const matThickness = $('#matThickness');
        const matGloss = $('#matGloss');
        const matFlammability = $('#matFlammability');
        const matChemRes = $('#matChemRes');
        const matUVStab = $('#matUVStab');

        const addBtn = $('#addEntryBtn');
        const entriesList = $('#entriesList');
        const entryCount = $('#entryCount');
        const clearAllBtn = $('#clearAllBtn');
        const clearTopBtn = $('#clearTopBtn');
        const generateBtn = $('#generateBtn');
        const printBtn = $('#printBtn');
        const excelBtn = $('#excelBtn');
        const specSheet = $('#specSheet');
        const toast = $('#toast');

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  MATERIAL CATALOG — name -> a representative real-world hex.
        //  Picking one material auto-fills the color swatch to save a trip
        //  to a swatch book for the common cases; the color picker still
        //  overrides it for anything more specific.
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        const MATERIAL_COLORS = {
            'aluminum': '#A8A9AD', 'aluminium': '#A8A9AD',
            'brushed aluminum': '#B7B9BC', 'anodized aluminum': '#8C8F94',
            'stainless steel': '#C0C0C2', 'brushed steel': '#B9BABC',
            'steel': '#71797E', 'cold rolled steel': '#71797E',
            'cast iron': '#4A4A4A', 'brass': '#B5A642', 'bronze': '#8C7853',
            'copper': '#B87333', 'chrome': '#DCDCDC', 'titanium': '#878681',
            'gold plating': '#D4AF37', 'silver plating': '#C0C0C0',
            'zinc': '#A8A9AD', 'die-cast zinc': '#A0A2A6',
            'abs': '#F2F2F0', 'pc/abs': '#F2F2F0', 'black abs': '#1C1C1E',
            'white abs': '#F5F5F3', 'polypropylene': '#EDEDEA', 'pp': '#EDEDEA',
            'polycarbonate': '#EAF2F5', 'pc': '#EAF2F5',
            'nylon': '#EDE8DC', 'nylon 6': '#EDE8DC', 'pa': '#EDE8DC',
            'tpu': '#D9D5CE', 'tpe': '#2B2B2B', 'rubber': '#2B2B2B',
            'black rubber': '#1A1A1A', 'silicone': '#E8E4DC',
            'clear silicone': '#EAEAE6', 'acrylic': '#EDF3F5',
            'polyurethane foam': '#E8E1D3', 'eva foam': '#D8D2C4',
            'oak': '#C19A6B', 'walnut': '#5B3A29', 'maple': '#E3C099',
            'birch plywood': '#E8C39E', 'bamboo': '#D3B67D', 'cork': '#B08968',
            'mdf': '#D8C79E', 'leather': '#7B4B2A', 'leather (black)': '#1C1712',
            'leather (tan)': '#B36A3C', 'leather (white)': '#EDE4D3',
            'pu leather': '#3A2A20', 'suede': '#8A5A34',
            'cotton canvas': '#E7E1D2', 'wool felt': '#8C8478',
            'denim': '#2E4A6B', 'linen': '#EDE6D6',
            'concrete': '#9B9B93', 'marble (white)': '#EDEBE6',
            'marble (black)': '#2B2B2C', 'granite': '#5A5A58',
            'glass': '#DCE8E9', 'clear glass': '#E4EEEE',
            'ceramic': '#F0EEE7', 'porcelain': '#F2EFE9',
            'carbon fiber': '#2A2A2C', 'cardboard': '#C1A374', 'kraft paper': '#C1A374',
            'anodized black': '#1B1B1D', 'anodized blue': '#2C4B7C',
            'anodized red': '#8C2A2A',
        };

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  PANTONE LOOKUP — a curated subset of commonly referenced Pantone
        //  Solid Coated codes mapped to their approximate published hex.
        //  Approximate on purpose: an exact match needs a licensed physical
        //  or digital Pantone library, which this tool does not carry. The
        //  UI is explicit about that ("approx.") so nobody specs a factory
        //  order off a screen-rendered guess.
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        const PANTONE_COLORS = {
            'pantone 100 c': '#F5E626', 'pantone 108 c': '#FFD100',
            'pantone 116 c': '#FFCD00', 'pantone 123 c': '#FFC72C',
            'pantone 130 c': '#EFA500', 'pantone 137 c': '#FFA300',
            'pantone 144 c': '#ED8B00', 'pantone 151 c': '#FF8200',
            'pantone 165 c': '#FF6720', 'pantone 172 c': '#FA4616',
            'pantone 178 c': '#F9423A', 'pantone 185 c': '#E4002B',
            'pantone 186 c': '#C8102E', 'pantone 199 c': '#D50032',
            'pantone 200 c': '#BA0C2F', 'pantone 202 c': '#862633',
            'pantone 206 c': '#9E1B32', 'pantone 213 c': '#D0006F',
            'pantone 219 c': '#CC0066', 'pantone 226 c': '#D0006A',
            'pantone 233 c': '#9E0060', 'pantone 242 c': '#7C1158',
            'pantone 254 c': '#79539B', 'pantone 259 c': '#5F259F',
            'pantone 266 c': '#5F249F', 'pantone 267 c': '#6338B4',
            'pantone 274 c': '#332B7C', 'pantone 280 c': '#00205B',
            'pantone 286 c': '#0033A0', 'pantone 293 c': '#003DA5',
            'pantone 300 c': '#0072CE', 'pantone 301 c': '#00629B',
            'pantone 306 c': '#00A9E0', 'pantone 312 c': '#00AEC7',
            'pantone 320 c': '#009CA6', 'pantone 322 c': '#008C95',
            'pantone 328 c': '#00594C', 'pantone 335 c': '#00594F',
            'pantone 340 c': '#00594C', 'pantone 347 c': '#009A44',
            'pantone 348 c': '#00843D', 'pantone 355 c': '#00A651',
            'pantone 361 c': '#43B02A', 'pantone 368 c': '#78BE21',
            'pantone 375 c': '#97D700', 'pantone 382 c': '#C4D600',
            'pantone 389 c': '#D9E12B', 'pantone 396 c': '#DCE022',
            'pantone 402 c': '#C7C0AE', 'pantone 415 c': '#8F8B80',
            'pantone 425 c': '#54585A', 'pantone 430 c': '#8E9089',
            'pantone 432 c': '#28313B', 'pantone 5395 c': '#93A9AC',
            'pantone 442 c': '#5B6770', 'pantone black c': '#2D2926',
            'pantone black 6 c': '#241F20', 'pantone cool gray 1 c': '#D9D9D6',
            'pantone cool gray 5 c': '#B1B3B3', 'pantone cool gray 9 c': '#75787B',
            'pantone cool gray 11 c': '#53565A', 'pantone warm gray 1 c': '#D6D2C4',
            'pantone warm gray 5 c': '#B7B1A4', 'pantone warm gray 9 c': '#8C8279',
            'pantone warm red c': '#F9423A', 'pantone process blue c': '#0085CA',
            'pantone reflex blue c': '#001489', 'pantone rhodamine red c': '#E10098',
            'pantone white': '#FEFEFE',
        };

        const FINISHES = [
            'Matte', 'Satin', 'Semi-gloss', 'Gloss', 'High-gloss', 'Soft-touch',
            'Textured', 'Fine Grain', 'Coarse Grain', 'Leather Grain', 'Ribbed',
            'Brushed', 'Polished', 'Bead-blasted', 'Shot-blasted', 'Sandblasted',
            'Anodized', 'Powder Coated', 'Chrome Plated', 'Nickel Plated',
            'Electroplated', 'Painted', 'Lacquered', 'Varnished', 'Oiled',
            'Waxed', 'Etched', 'Embossed', 'Debossed', 'Knurled',
            'As-cast', 'As-machined', 'Tumbled', 'Honed', 'Antimicrobial',
        ];

        function populateMaterialCatalog() {
            const names = Object.keys(MATERIAL_COLORS)
                .sort((a, b) => a.localeCompare(b));
            materialCatalog.innerHTML = names
                .map((n) => `<option value="${escAttr(n.replace(/\b\w/g, c => c.toUpperCase()))}">`)
                .join('');
            const finishCatalog = $('#finishCatalog');
            if (finishCatalog) {
                finishCatalog.innerHTML = FINISHES
                    .map((f) => `<option value="${escAttr(f)}">`).join('');
            }
        }

        function tryMaterialColorMatch() {
            const key = partMaterial.value.trim().toLowerCase();
            const hex = MATERIAL_COLORS[key];
            if (!hex) { return; }
            partColor.value = hex;
            colorHexDisplay.textContent = hex;
        }

        function tryPantoneMatch() {
            const key = partPantone.value.trim().toLowerCase();
            const hex = PANTONE_COLORS[key];
            if (hex) {
                partColor.value = hex;
                colorHexDisplay.textContent = hex;
                pantoneMatch.textContent = `Matched (approx.) → ${hex}`;
                pantoneMatch.hidden = false;
                pantoneMatch.classList.remove('no-match');
            } else if (key) {
                pantoneMatch.textContent = 'Not in the built-in list — color picker still applies.';
                pantoneMatch.hidden = false;
                pantoneMatch.classList.add('no-match');
            } else {
                pantoneMatch.hidden = true;
            }
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  INIT
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        /* ---- Persist working state across navigation (thedesigntools.site) ----
           Saved state includes idCounter, not just entries: without it, a
           fresh page load restarts id generation at 1, which can collide
           with a restored entry's own old id and break the row-action
           delegation that matches on data-id. */
        function tdtSaveCMFState(){
            if (typeof window.tdtSaveState !== 'function') { return; }
            window.tdtSaveState('cmf-spec-generator', {
                entries: entries,
                idCounter: idCounter,
                project: {
                    name: projectName.value, client: client.value,
                    designer: designer.value, date: projectDate.value,
                },
            });
        }

        function init() {
            populateMaterialCatalog();
            const today = new Date().toISOString().split('T')[0];
            projectDate.value = today;

            partColor.addEventListener('input', () => {
                colorHexDisplay.textContent = partColor.value;
            });

            [projectName, client, designer, projectDate].forEach((el) => {
                el.addEventListener('change', tdtSaveCMFState);
            });

            partMaterial.addEventListener('input', tryMaterialColorMatch);
            partPantone.addEventListener('input', tryPantoneMatch);

            addBtn.addEventListener('click', addEntry);

            partName.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') addEntry();
            });

            clearAllBtn.addEventListener('click', clearAllEntries);
            clearTopBtn.addEventListener('click', clearAllEntries);

            generateBtn.addEventListener('click', updateSpecSheet);

            printBtn.addEventListener('click', () => {
                if (entries.length === 0) {
                    showToast('Add at least one CMF entry first', 'error');
                    return;
                }
                /* Print isolates whatever is already rendered in #specSheet,
                   which only reflects entries as of the last Generate click
                   — not the live entries array. Add three parts, forget to
                   hit Generate, then Print, and the PDF silently ships
                   without them. downloadExcel() never had this problem
                   because it reads straight from entries; print now does
                   the same by forcing a regenerate first. */
                updateSpecSheet();
                window.print();
            });

            excelBtn.addEventListener('click', downloadExcel);

            wireSpecSheetEvents();

            /* A first-ever visit still sees the demo set, exactly as before.
               A returning visit restores what was actually there — including
               a deliberately emptied sheet, which is a real prior action and
               not a reason to fall back to the demo data. tdtLoadState()
               returns null only when nothing was ever saved; an empty array
               from a cleared sheet is a valid, distinct saved state. */
            const saved = (typeof window.tdtLoadState === 'function')
                ? window.tdtLoadState('cmf-spec-generator') : null;
            if (saved && Array.isArray(saved.entries)) {
                entries = saved.entries;
                idCounter = Math.max(idCounter, Number(saved.idCounter) || 0);
                if (saved.project) {
                    if (saved.project.name)     { projectName.value = saved.project.name; }
                    if (saved.project.client)   { client.value = saved.project.client; }
                    if (saved.project.designer) { designer.value = saved.project.designer; }
                    if (saved.project.date)     { projectDate.value = saved.project.date; }
                }
                renderEntries();
                updateSpecSheet();
            } else {
                loadDemoData();
            }
        }

        function clearAllEntries() {
            if (entries.length === 0) return;
            if (confirm('Delete all CMF entries?')) {
                entries = [];
                renderEntries();
                updateSpecSheet();
                showToast('All entries cleared', 'error');
            }
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  DEMO DATA (10 Entries)
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        function loadDemoData() {
            const demo = [{
                id: ++idCounter,
                part: 'Seat Shell',
                color: '#2d3748',
                pantone: 'PANTONE 432 C',
                material: 'PC/ABS',
                finish: 'Matte',
                texture: 'Fine Grain',
                notes: 'Structural base',
                grain: 'Fine',
                draftAngle: '3°',
                hardness: 'Rockwell R118',
                roughness: 'Ra 0.4',
                treatment: 'UV Coating',
                thickness: '3.5 mm',
                gloss: '30 GU',
                flammability: 'UL94 V-0',
                chemRes: 'Good',
                uvStab: '500 hrs'
            }, {
                id: ++idCounter,
                part: 'Seat Cushion',
                color: '#1a202c',
                material: 'Polyurethane Foam',
                finish: 'Soft-touch',
                texture: 'Open Cell',
                notes: 'High-resilience',
                grain: 'Open Cell',
                draftAngle: 'N/A',
                hardness: 'Shore 25A',
                roughness: 'Ra 2.5',
                treatment: 'Antimicrobial',
                thickness: '40 mm',
                gloss: '10 GU',
                flammability: 'CAL 117',
                chemRes: 'Fair',
                uvStab: '200 hrs'
            }, {
                id: ++idCounter,
                part: 'Backrest Frame',
                color: '#4a5568',
                material: 'Nylon 6',
                finish: 'Matte',
                texture: 'Ribbed',
                notes: 'Glass-filled',
                grain: 'Matte',
                draftAngle: '2°',
                hardness: 'Rockwell R120',
                roughness: 'Ra 0.8',
                treatment: 'Glass-filled',
                thickness: '4.0 mm',
                gloss: '20 GU',
                flammability: 'UL94 V-2',
                chemRes: 'Excellent',
                uvStab: '800 hrs'
            }, {
                id: ++idCounter,
                part: 'Armrest Pad',
                color: '#2d2d2d',
                material: 'PU Leather',
                finish: 'Smooth',
                texture: 'Smooth',
                notes: 'Topcoat finish',
                grain: 'Smooth',
                draftAngle: 'N/A',
                hardness: 'Shore 60A',
                roughness: 'Ra 0.2',
                treatment: 'Topcoat',
                thickness: '2.0 mm',
                gloss: '15 GU',
                flammability: 'FMVSS 302',
                chemRes: 'Good',
                uvStab: '300 hrs'
            }, {
                id: ++idCounter,
                part: 'Gas Cylinder',
                color: '#c0c0c0',
                material: 'Steel',
                finish: 'Polished',
                texture: 'Polished',
                notes: 'Chrome plated',
                grain: 'Polished',
                draftAngle: 'N/A',
                hardness: 'HRC 32',
                roughness: 'Ra 0.1',
                treatment: 'Chrome Plated',
                thickness: '1.5 mm',
                gloss: '90 GU',
                flammability: 'Non-flammable',
                chemRes: 'Excellent',
                uvStab: '1000 hrs'
            }, {
                id: ++idCounter,
                part: 'Base Star',
                color: '#718096',
                material: 'Aluminum',
                finish: 'Shot-blasted',
                texture: 'Shot-blasted',
                notes: 'Anodized finish',
                grain: 'Shot-blasted',
                draftAngle: '5°',
                hardness: 'HB 80',
                roughness: 'Ra 1.6',
                treatment: 'Anodized',
                thickness: '5.0 mm',
                gloss: '40 GU',
                flammability: 'Non-flammable',
                chemRes: 'Excellent',
                uvStab: '1500 hrs'
            }, {
                id: ++idCounter,
                part: 'Caster Wheel',
                color: '#1a202c',
                material: 'Polyurethane',
                finish: 'Tread',
                texture: 'Tread',
                notes: 'Durable caster',
                grain: 'Tread',
                draftAngle: 'N/A',
                hardness: 'Shore 95A',
                roughness: 'Ra 1.2',
                treatment: 'None',
                thickness: '10 mm',
                gloss: '60 GU',
                flammability: 'UL94 HB',
                chemRes: 'Good',
                uvStab: '400 hrs'
            }, {
                id: ++idCounter,
                part: 'Tilt Mechanism',
                color: '#a0aec0',
                material: 'Die-cast Zinc',
                finish: 'As-cast',
                texture: 'As-cast',
                notes: 'Powder coated',
                grain: 'As-cast',
                draftAngle: '1°',
                hardness: 'HB 100',
                roughness: 'Ra 3.2',
                treatment: 'Powder Coat',
                thickness: '6.0 mm',
                gloss: '25 GU',
                flammability: 'Non-flammable',
                chemRes: 'Excellent',
                uvStab: '1200 hrs'
            }, {
                id: ++idCounter,
                part: 'Lumbar Support',
                color: '#2f855a',
                pantone: 'PANTONE 355 C',
                material: 'PP',
                finish: 'Ribbed',
                texture: 'Ribbed',
                notes: 'Anti-static',
                grain: 'Ribbed',
                draftAngle: '2.5°',
                hardness: 'Rockwell R100',
                roughness: 'Ra 0.6',
                treatment: 'Anti-static',
                thickness: '3.0 mm',
                gloss: '10 GU',
                flammability: 'UL94 V-2',
                chemRes: 'Good',
                uvStab: '600 hrs'
            }, {
                id: ++idCounter,
                part: 'Headrest',
                color: '#553c9a',
                material: 'Memory Foam + Fabric',
                finish: 'Knit',
                texture: 'Knit',
                notes: 'Fire retardant',
                grain: 'Knit',
                draftAngle: 'N/A',
                hardness: 'Shore 15A',
                roughness: 'Ra 3.0',
                treatment: 'Fire Retardant',
                thickness: '25 mm',
                gloss: '5 GU',
                flammability: 'CAL 117',
                chemRes: 'Fair',
                uvStab: '250 hrs'
            }];

            entries = demo;
            renderEntries();
            updateSpecSheet();
            showToast('10 demo entries loaded', 'success');
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  ADD ENTRY
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        function addEntry() {
            const name = partName.value.trim();
            if (!name) {
                showToast('Please enter a part / component name', 'error');
                partName.focus();
                return;
            }

            const entry = {
                id: ++idCounter,
                part: name,
                color: partColor.value,
                pantone: partPantone.value.trim(),
                material: partMaterial.value.trim() || '—',
                finish: partFinish.value.trim() || '—',
                texture: partTexture.value.trim() || '—',
                notes: partNotes.value.trim() || '',
                grain: matGrain.value.trim() || '—',
                draftAngle: matDraftAngle.value.trim() || '—',
                hardness: matHardness.value.trim() || '—',
                roughness: matRoughness.value.trim() || '—',
                treatment: matTreatment.value.trim() || '—',
                thickness: matThickness.value.trim() || '—',
                gloss: matGloss.value.trim() || '—',
                flammability: matFlammability.value.trim() || '—',
                chemRes: matChemRes.value.trim() || '—',
                uvStab: matUVStab.value.trim() || '—',
            };

            entries.push(entry);
            renderEntries();
            updateSpecSheet();

            // Clear basic fields (keep advanced and color)
            partName.value = '';
            partMaterial.value = '';
            partPantone.value = '';
            pantoneMatch.hidden = true;
            partFinish.value = '';
            partTexture.value = '';
            partNotes.value = '';
            // Optionally clear advanced? No, leave them for convenience if adding similar parts.
            // But we clear them to avoid confusion.
            matGrain.value = '';
            matDraftAngle.value = '';
            matHardness.value = '';
            matRoughness.value = '';
            matTreatment.value = '';
            matThickness.value = '';
            matGloss.value = '';
            matFlammability.value = '';
            matChemRes.value = '';
            matUVStab.value = '';

            partName.focus();
            showToast(`Added “${entry.part}”`, 'success');
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  DELETE ENTRY
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        function deleteEntry(id) {
            const entry = entries.find(e => e.id === id);
            if (!entry) return;
            if (!confirm(`Delete “${entry.part}”?`)) return;
            entries = entries.filter(e => e.id !== id);
            renderEntries();
            updateSpecSheet();
            showToast(`Removed “${entry.part}”`, 'error');
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  RENDER ENTRIES
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        function renderEntries() {
            /* Persisted here because every mutator in this file — add,
               delete, move, insert, clear, and the delegated cell-edit
               handler — already calls renderEntries() as its final step, so
               this one line covers all of them without seven separate hooks.
               Losing a spec sheet by following a link to another tool, with
               no warning that it would happen, was the worst failure this
               suite had; the fix is to just not lose it. */
            tdtSaveCMFState();
            entryCount.textContent = entries.length;

            if (entries.length === 0) {
                entriesList.innerHTML = `
                    <div class="empty-state">
                        <div class="icon">📋</div>
                        <p>No entries yet.<br />Add your first CMF specification.</p>
                    </div>
                `;
                return;
            }

            let html = '';
            entries.forEach((e) => {
                const color = e.color || '#888';
                const hasAdvanced = e.grain || e.draftAngle || e.hardness || e.roughness || e.treatment || e.thickness || e
                    .gloss || e.flammability || e.chemRes || e.uvStab;
                html += `
                    <div class="entry-item">
                        <div class="entry-swatch" style="background:${color};"></div>
                        <div class="entry-info">
                            <div class="name">
                                ${escHtml(e.part)}
                                ${hasAdvanced ? '<span class="badge-advanced">Advanced</span>' : ''}
                            </div>
                            <div class="details">
                                <span><span class="dot" style="background:${color};"></span> ${escHtml(color)}${e.pantone ? ' · ' + escHtml(e.pantone) : ''}</span>
                                <span>${escHtml(e.material)}</span>
                                <span>${escHtml(e.finish)}</span>
                            </div>
                        </div>
                        <div class="entry-actions">
                            <button class="delete-btn" data-id="${e.id}" title="Delete">✕</button>
                        </div>
                    </div>
                `;
            });

            entriesList.innerHTML = html;

            entriesList.querySelectorAll('.delete-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    deleteEntry(Number(btn.dataset.id));
                });
            });
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  UPDATE SPEC SHEET
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        function updateSpecSheet() {
            if (entries.length === 0) {
                specSheet.className = 'spec-sheet empty';
                // The empty state offers its own way in. Once rows can be
                // created from the sheet, sending the user back to the
                // sidebar is the only route out of an empty table — which is
                // a dead end the rest of the tool no longer has.
                specSheet.innerHTML = `
                    <div class="big-icon">📐</div>
                    <h3>No CMF Data</h3>
                    <p>Add a part in the sidebar, or start a row here and fill it in directly.</p>
                    <button type="button" class="row-add-btn" data-action="append">＋ Add the first row</button>
                `;
                return;
            }

            specSheet.className = 'spec-sheet';

            const pName = escHtml(projectName.value) || 'Untitled Project';
            const pClient = escHtml(client.value) || '—';
            const pDate = escHtml(projectDate.value) || '—';
            const pDesigner = escHtml(designer.value) || '—';

            // Text columns render as inputs, bound to the entry via data-id /
            // data-field, so the sheet can be edited in place without going
            // back to the sidebar form. See wireSpecSheetEvents() for how
            // edits write back to `entries` without losing focus mid-edit.
            // `listId` attaches a datalist so autocomplete works on the
            // generated sheet too, not only in the sidebar form — the
            // suggestions were previously unreachable once a row existed.
            const cell = (e, field, extraClass, listId) =>
                `<input type="text" class="cell-input${extraClass ? ' ' + extraClass : ''}"
                    value="${escAttr(e[field])}" data-id="${e.id}" data-field="${field}"
                    ${listId ? `list="${listId}"` : ''} autocomplete="off"
                    aria-label="${escAttr(field)}">`;

            // Part, Colour, Material and Finish are the core of a CMF sheet
            // and always show. The advanced manufacturing properties only
            // earn a column if at least one part actually specifies one —
            // fourteen columns of "—" is not a spec, it is noise, and it
            // pushes the real content off the side of the page.
            const OPTIONAL_COLS = [
                ['grain', 'Grain'], ['draftAngle', 'Draft Angle'],
                ['hardness', 'Hardness'], ['roughness', 'Roughness'],
                ['treatment', 'Treatment'], ['thickness', 'Thickness'],
                ['gloss', 'Gloss'], ['flammability', 'Flammability'],
                ['chemRes', 'Chem Resistance'], ['uvStab', 'UV Stability'],
            ];
            const visibleCols = OPTIONAL_COLS.filter(([field]) =>
                entries.some((e) => hasValue(e[field])));
            const hiddenCount = OPTIONAL_COLS.length - visibleCols.length;

            let rows = '';
            entries.forEach((e, i) => {
                const color = normaliseHex(e.color);
                rows += `
                    <tr data-row-id="${e.id}">
                        <td data-label="Part">${cell(e, 'part', 'cell-input--part')}</td>
                        <td data-label="Color">
                            <div class="swatch-cell">
                                <input type="color" class="swatch-picker" value="${escAttr(color)}"
                                    data-id="${e.id}" data-field="color" aria-label="Pick colour"
                                    title="Pick a colour">
                                <input type="text" class="cell-input hex" value="${escAttr(e.color)}"
                                    data-id="${e.id}" data-field="color" aria-label="Colour hex">
                                <input type="text" class="cell-input pantone-cell${e.pantone ? '' : ' pantone-cell--empty'}"
                                    placeholder="Pantone" value="${escAttr(e.pantone || '')}"
                                    data-id="${e.id}" data-field="pantone" aria-label="Pantone">
                            </div>
                        </td>
                        <td data-label="Material">${cell(e, 'material', null, 'materialCatalog')}</td>
                        <td data-label="Finish">${cell(e, 'finish', null, 'finishCatalog')}</td>
                        ${visibleCols.map(([field, label]) => `<td data-label="${escAttr(label)}">${cell(e, field)}</td>`).join('')}
                        <td class="row-actions">
                            <button type="button" class="row-move" data-action="up" data-id="${e.id}" title="Move up" ${i === 0 ? 'disabled' : ''}>↑</button>
                            <button type="button" class="row-move" data-action="down" data-id="${e.id}" title="Move down" ${i === entries.length - 1 ? 'disabled' : ''}>↓</button>
                            <button type="button" class="row-insert" data-action="insert" data-id="${e.id}" title="Insert a row below">＋</button>
                            <button type="button" class="row-delete" data-action="delete" data-id="${e.id}" title="Delete row">✕</button>
                        </td>
                    </tr>
                `;
            });

            specSheet.innerHTML = `
                <div class="spec-header">
                    <div class="title-group">
                        <h2 class="spec-doc-title">${pName}</h2>
                        <div class="sub">CMF Specification Sheet</div>
                    </div>
                    <div class="meta-group">
                        <div><strong>Client</strong> ${pClient}</div>
                        <div><strong>Date</strong> ${pDate}</div>
                        <div><strong>Designer</strong> ${pDesigner}</div>
                    </div>
                </div>

                <div class="spec-toolbar">
                    <p class="spec-edit-hint">Click any cell to edit. <strong>↑ ↓</strong> reorder, <strong>＋</strong> inserts a row below, <strong>✕</strong> deletes.${
                        hiddenCount
                            ? ` ${hiddenCount} advanced ${hiddenCount === 1 ? 'column is' : 'columns are'} hidden because no part uses ${hiddenCount === 1 ? 'it' : 'them'}.`
                            : ''
                    }</p>
                    <button type="button" class="row-add-btn" data-action="append">＋ Add row</button>
                </div>

                <div class="table-scroll">
                    <table class="spec-table">
                        <thead>
                            <tr>
                                <th>Part</th>
                                <th>Color</th>
                                <th>Material</th>
                                <th>Finish</th>
                                ${visibleCols.map(([, label]) => `<th>${label}</th>`).join('')}
                                <th class="actions-head">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rows}
                        </tbody>
                    </table>
                </div>

                <div class="spec-footer">
                    <span>Generated with CMF Spec Generator Pro</span>
                    <span class="notes">${entries.length} entries · Rev. 1.0</span>
                </div>
            `;
        }

        // A field counts as filled only if it holds something a supplier could
        // act on. The form writes an em dash for "not specified", so that and
        // the usual blanks are all treated as empty.
        function hasValue(v) {
            const s = String(v == null ? '' : v).trim();
            return s !== '' && s !== '—' && s !== '-' && s.toLowerCase() !== 'n/a';
        }

        // <input type="color"> silently falls back to #000000 for anything it
        // cannot parse, which would turn a half-typed hex into black. Only
        // hand it a value it will accept, and leave the text field alone.
        function normaliseHex(v) {
            const s = String(v == null ? '' : v).trim();
            if (/^#[0-9a-f]{6}$/i.test(s)) return s;
            if (/^#[0-9a-f]{3}$/i.test(s)) {
                return '#' + s[1] + s[1] + s[2] + s[2] + s[3] + s[3];
            }
            return '#888888';
        }

        function blankEntry() {
            return {
                id: ++idCounter, part: 'New part', color: '#cccccc', pantone: '',
                material: '', finish: '', texture: '', notes: '',
                grain: '', draftAngle: '', hardness: '', roughness: '',
                treatment: '', thickness: '', gloss: '', flammability: '',
                chemRes: '', uvStab: '',
            };
        }

        function insertEntryAfter(id) {
            const i = entries.findIndex((x) => x.id === id);
            const entry = blankEntry();
            entries.splice(i === -1 ? entries.length : i + 1, 0, entry);
            renderEntries();
            updateSpecSheet();
            // Put the caret straight in the new row's Part cell — the row is
            // useless until it is named, so don't make the user hunt for it.
            const input = specSheet.querySelector(
                `tr[data-row-id="${entry.id}"] .cell-input--part`);
            if (input) { input.focus(); input.select(); }
            showToast('Row inserted', 'success');
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  SPEC SHEET INTERACTIVITY (edit / reorder / delete in place)
        //  Bound once to the static #specSheet container, not re-bound on
        //  every render — event delegation means it survives innerHTML
        //  being replaced, and editing a cell never re-renders the table
        //  (which would drop focus mid-keystroke). Reordering/deleting are
        //  discrete clicks, so those re-render safely.
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        function wireSpecSheetEvents() {
            specSheet.addEventListener('input', (ev) => {
                const input = ev.target;
                if (!input.classList) return;

                const isCell = input.classList.contains('cell-input');
                const isPicker = input.classList.contains('swatch-picker');
                if (!isCell && !isPicker) return;

                const id = Number(input.dataset.id);
                const field = input.dataset.field;
                const entry = entries.find((x) => x.id === id);
                if (!entry) return;

                entry[field] = input.value;

                const row = specSheet.querySelector(`tr[data-row-id="${id}"]`);

                if (field === 'color') {
                    // The picker and the hex field are two views of one value.
                    // Whichever the user touched updates the other, but never
                    // itself — writing back to the focused field would fight
                    // the caret while typing.
                    const picker = row && row.querySelector('.swatch-picker');
                    const hex = row && row.querySelector('.cell-input.hex');
                    const valid = isValidHex(input.value);

                    if (isPicker && hex) {
                        hex.value = input.value;
                        hex.classList.remove('cell-input--invalid');
                    } else if (isCell) {
                        if (valid && picker) { picker.value = normaliseHex(input.value); }
                        input.classList.toggle('cell-input--invalid', !valid);
                    }
                }

                if (field === 'pantone') {
                    input.classList.toggle('pantone-cell--empty', !input.value.trim());
                }

                // Choosing a known material from the datalist fills the colour,
                // the same as it does in the sidebar form — but only when the
                // row is still on its default grey, so it never overwrites a
                // colour someone deliberately set.
                if (field === 'material') {
                    const hexFor = MATERIAL_COLORS[input.value.trim().toLowerCase()];
                    if (hexFor && normaliseHex(entry.color) === '#cccccc') {
                        entry.color = hexFor;
                        const picker = row && row.querySelector('.swatch-picker');
                        const hex = row && row.querySelector('.cell-input.hex');
                        if (picker) picker.value = hexFor;
                        if (hex) hex.value = hexFor;
                    }
                }

                // Keep the sidebar list in sync. #entriesList is a different
                // DOM subtree from #specSheet, so rebuilding it here never
                // touches the input the user is actively typing in.
                renderEntries();
            });

            specSheet.addEventListener('click', (ev) => {
                const btn = ev.target.closest('[data-action]');
                if (!btn || !specSheet.contains(btn)) return;

                const id = Number(btn.dataset.id);
                const action = btn.dataset.action;

                if (action === 'delete') {
                    deleteEntry(id);
                } else if (action === 'up') {
                    moveEntry(id, -1);
                } else if (action === 'down') {
                    moveEntry(id, 1);
                } else if (action === 'insert') {
                    insertEntryAfter(id);
                } else if (action === 'append') {
                    insertEntryAfter(entries.length ? entries[entries.length - 1].id : -1);
                }
            });
        }

        function moveEntry(id, direction) {
            const i = entries.findIndex((x) => x.id === id);
            const j = i + direction;
            if (i === -1 || j < 0 || j >= entries.length) return;
            [entries[i], entries[j]] = [entries[j], entries[i]];
            renderEntries();
            updateSpecSheet();
        }

        function isValidHex(v) {
            return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test((v || '').trim());
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  EXCEL EXPORT
        //  No third-party library, no network call — this tool's whole point
        //  is running entirely client-side. Generates the legacy Excel 2003
        //  "SpreadsheetML" XML format: pure text (no ZIP), which Excel opens
        //  natively without the "file format doesn't match extension"
        //  warning that a renamed-CSV or renamed-HTML trick produces.
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        function downloadExcel() {
            if (entries.length === 0) {
                showToast('Add at least one CMF entry first', 'error');
                return;
            }

            const escXml = (v) => String(v == null ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

            // Mirrors the on-screen sheet: the core columns always, plus any
            // optional property at least one part specifies. Exporting ten
            // empty columns would just move the tidying-up into Excel.
            const CORE = [
                ['Part', 'part'], ['Color', 'color'], ['Pantone', 'pantone'],
                ['Material', 'material'], ['Finish', 'finish'],
            ];
            const OPTIONAL = [
                ['Grain', 'grain'], ['Draft Angle', 'draftAngle'],
                ['Hardness', 'hardness'], ['Roughness', 'roughness'],
                ['Treatment', 'treatment'], ['Thickness', 'thickness'],
                ['Gloss', 'gloss'], ['Flammability', 'flammability'],
                ['Chem Resistance', 'chemRes'], ['UV Stability', 'uvStab'],
                ['Notes', 'notes'],
            ];
            const cols = CORE.concat(
                OPTIONAL.filter(([, field]) => entries.some((e) => hasValue(e[field]))));

            const headerRow = '<Row>' + cols.map(([label]) =>
                `<Cell><Data ss:Type="String">${escXml(label)}</Data></Cell>`).join('') + '</Row>';

            const dataRows = entries.map((e) => '<Row>' + cols.map(([, field]) =>
                `<Cell><Data ss:Type="String">${escXml(e[field] || '')}</Data></Cell>`).join('') + '</Row>').join('');

            const meta = [
                ['Project', projectName.value], ['Client', client.value],
                ['Date', projectDate.value], ['Designer', designer.value],
            ];
            const metaRows = meta.map(([label, val]) => '<Row>' +
                `<Cell><Data ss:Type="String">${escXml(label)}</Data></Cell>` +
                `<Cell><Data ss:Type="String">${escXml(val)}</Data></Cell></Row>`).join('');

            const xml = `<?xml version="1.0"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
 <Worksheet ss:Name="Project">
  <Table>${metaRows}</Table>
 </Worksheet>
 <Worksheet ss:Name="CMF Spec Sheet">
  <Table>${headerRow}${dataRows}</Table>
 </Worksheet>
</Workbook>`;

            const blob = new Blob([xml], { type: 'application/vnd.ms-excel' });
            const url = URL.createObjectURL(blob);
            const safeName = (projectName.value.trim() || 'cmf-spec-sheet')
                .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');

            // Appended to the DOM before clicking, then removed: a detached
            // anchor's .click() is a silent no-op in Firefox.
            const a = document.createElement('a');
            a.href = url;
            a.download = `${safeName}.xls`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(() => URL.revokeObjectURL(url), 1000);

            showToast('Excel file downloaded', 'success');
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  TOAST
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        let toastTimer = null;

        function showToast(msg, type = 'success') {
            toast.textContent = msg;
            toast.className = `toast ${type}`;
            clearTimeout(toastTimer);
            void toast.offsetWidth;
            toast.classList.add('show');
            toastTimer = setTimeout(() => {
                toast.classList.remove('show');
            }, 2800);
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  UTILITY
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        function escHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        // escHtml() is safe for element content but not for a value="..."
        // attribute: it doesn't escape double quotes, so a part name typed
        // with one would close the attribute early and let its own trailing
        // text run as markup. Needed once the table cells became <input>s.
        function escAttr(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        //  BOOT
        // ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
        document.addEventListener('DOMContentLoaded', init);

        /* ---- Shared swatch tray integration (thedesigntools.site) ----
           CMF has no single "current colour" the way the wheel or contrast
           checker do — it has a whole table of part colours. The sidebar's
           "add new entry" colour field is the one unambiguous target: it is
           the colour about to be used, same role as the wheel's base or the
           invoice's... well, invoice has none, which is why this pattern
           does not extend there. 'change' only, both here and on the
           generated table's swatches — the existing delegated 'input'
           listener in wireSpecSheetEvents() fires on every keystroke and
           drag frame, which would spam the tray with noise instead of
           settled choices. */
        /* Guard lives inside each callback, not around registration — see
           the matching comment in color-wheel.html for why. */
        if (partColor) {
            partColor.addEventListener('change', function(){
                if (typeof window.tdtAddSwatch !== 'function') { return; }
                window.tdtAddSwatch(partColor.value);
            });
        }
        if (specSheet) {
            specSheet.addEventListener('change', function(e){
                if (typeof window.tdtAddSwatch !== 'function') { return; }
                var t = e.target;
                var isSwatch = t.classList && t.classList.contains('swatch-picker');
                var isHexCell = t.classList && t.classList.contains('cell-input') && t.dataset.field === 'color';
                if (!isSwatch && !isHexCell) { return; }
                if (/^#[0-9a-f]{6}$/i.test(t.value)) { window.tdtAddSwatch(t.value); }
            });
        }

        window.tdtApplySwatch = function(hex){
            if (!partColor) { return; }
            partColor.value = hex;
            if (colorHexDisplay) { colorHexDisplay.textContent = hex; }
        };
TDT_CMF_SPEC_GENERATOR_JS
,
		),
		'invoice-generator' => array(
			'title' => 'Invoice Generator',
			'h1'    => 'Invoice generator',
			'desc'  => 'Create and print a freelance design invoice in the browser. Line items, per-item tax, discounts and your own logo. Nothing is uploaded and no account is needed.',
			'lede'  => 'Fill in your details, add line items with their own tax rates, and print the invoice or save it as a PDF. Nothing is uploaded and nothing is stored — close the tab and it is gone.',
			'css' => <<<'TDT_INVOICE_GENERATOR_CSS'
.tdt-app #invoice-tool{
      font-family: var(--font);
      color: var(--text);
      max-width: 1200px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 30px;
      background: var(--light-bg);
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }.tdt-app #invoice-tool *{
      box-sizing: border-box;
    }.tdt-app #invoice-tool h2{
      margin-top: 0;
      color: var(--primary);
      border-bottom: 2px solid var(--accent);
      padding-bottom: 8px;
    }.tdt-app #invoice-tool fieldset{
      border: 1px solid var(--border);
      border-radius: 8px;
      margin-bottom: 15px;
      padding: 12px 15px;
      background: #fff;
    }.tdt-app #invoice-tool legend{
      font-weight: 600;
      color: var(--primary);
      padding: 0 6px;
    }.tdt-app #invoice-tool label{
      display: block;
      margin-bottom: 4px;
      font-size: 0.9rem;
      font-weight: 500;
    }.tdt-app #invoice-tool input, .tdt-app #invoice-tool textarea{
      width: 100%;
      padding: 8px 10px;
      margin-bottom: 10px;
      border: 1px solid var(--border);
      border-radius: 6px;
      font-size: 0.95rem;
      font-family: inherit;
    }.tdt-app #invoice-tool input:focus, .tdt-app #invoice-tool textarea:focus{
      outline: 2px solid var(--accent);
      border-color: transparent;
    }.tdt-app #invoice-tool .form-row{
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }.tdt-app #invoice-tool .form-row.three{
      grid-template-columns: 1fr 1fr 1fr;
    }.tdt-app #invoice-tool table{
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 10px;
      background: #fff;
    }.tdt-app #invoice-tool table th, .tdt-app #invoice-tool table td{
      border: 1px solid var(--border);
      padding: 8px;
      text-align: left;
      vertical-align: middle;
    }.tdt-app #invoice-tool table th{
      background: var(--primary);
      color: #fff;
      font-size: 0.85rem;
    }.tdt-app #invoice-tool .item-amount{
      text-align: right;
      font-weight: 600;
    }.tdt-app #invoice-tool .remove-row{
      background: #e74c3c;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      padding: 5px 8px;
      font-size: 0.8rem;
    }.tdt-app #invoice-tool .remove-row:hover{
      background: #c0392b;
    }.tdt-app #invoice-tool .btn{
      display: inline-block;
      padding: 10px 20px;
      background: var(--accent);
      color: #fff;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 1rem;
      margin-right: 10px;
      margin-top: 10px;
    }.tdt-app #invoice-tool .btn.secondary{
      background: #6c757d;
    }.tdt-app #invoice-tool .btn:hover{
      opacity: 0.9;
    }.tdt-app #invoice-tool .totals-inputs{
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 10px 0;
    }.tdt-app #invoice-tool .totals-inputs label{
      margin: 0;
      white-space: nowrap;
    }.tdt-app #invoice-tool .totals-inputs input{
      width: 100px;
      margin: 0;
    }.tdt-app #invoice-tool .invoice-preview{
      background: var(--preview-bg);
      border-radius: 8px;
      padding: 25px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      height: fit-content;
      font-size: 0.95rem;
    }.tdt-app #invoice-tool .invoice-preview h3{
      margin-top: 0;
      color: var(--primary);
      text-align: center;
    }.tdt-app #invoice-tool .preview-header{
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 20px;
      border-bottom: 2px solid var(--primary);
      padding-bottom: 15px;
    }.tdt-app #invoice-tool .preview-logo{
      max-width: 120px;
      max-height: 80px;
      object-fit: contain;
      margin-bottom: 10px;
    }.tdt-app #invoice-tool .preview-company{
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--primary);
    }.tdt-app #invoice-tool .preview-client{
      margin-bottom: 15px;
    }.tdt-app #invoice-tool .preview-details{
      display: flex;
      justify-content: flex-end;
      gap: 20px;
      margin-bottom: 20px;
    }.tdt-app #invoice-tool .preview-details div{
      text-align: right;
    }.tdt-app #invoice-tool .preview-table{
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 15px;
    }.tdt-app #invoice-tool .preview-table th, .tdt-app #invoice-tool .preview-table td{
      border: 1px solid var(--border);
      padding: 8px;
      text-align: left;
      font-size: 0.9rem;
    }.tdt-app #invoice-tool .preview-table th{
      background: var(--primary);
      color: #fff;
    }.tdt-app #invoice-tool .preview-table td.amount, .tdt-app #invoice-tool .preview-table th.amount{
      text-align: right;
    }.tdt-app #invoice-tool .preview-totals{
      display: flex;
      justify-content: flex-end;
      margin-bottom: 20px;
    }.tdt-app #invoice-tool .preview-totals table{
      width: 250px;
      border-collapse: collapse;
    }.tdt-app #invoice-tool .preview-totals td{
      padding: 6px 8px;
      border: none;
    }.tdt-app #invoice-tool .preview-totals tr.total-row td{
      font-weight: 700;
      border-top: 2px solid var(--primary);
    }.tdt-app #invoice-tool .preview-notes{
      margin-top: 15px;
      padding: 10px;
      background: #f1f1f1;
      border-radius: 6px;
      white-space: pre-wrap;
    }
    
    @media (max-width: 900px) {.tdt-app #invoice-tool{
        grid-template-columns: 1fr;
      }
    }
    @media (max-width: 600px) {.tdt-app #invoice-tool .form-row, .tdt-app #invoice-tool .form-row.three{
        grid-template-columns: 1fr;
      }.tdt-app #invoice-tool table{
        display: block;
        overflow-x: auto;
        white-space: nowrap;
      }.tdt-app #invoice-tool .invoice-preview{
        padding: 15px;
      }.tdt-app #invoice-tool .preview-header{
        flex-direction: column;
      }.tdt-app #invoice-tool .preview-details{
        flex-direction: column;
        align-items: flex-end;
      }
    }
    
    @media print {.tdt-app #invoice-tool .invoice-preview{
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        box-shadow: none;
        border-radius: 0;
        padding: 20px;
      }.tdt-app #invoice-tool .invoice-form, .tdt-app #invoice-tool .btn{
        display: none !important;
      }
    }

/* Tool-specific tokens the site does not define, scoped to the wrapper. */
.tdt-app{
  --accent2:#4f6fff;
  --green:var(--free);
  --red:#B42318;
  --sidebar-w:100%;
  --angle:90deg;
  --anim-speed:6s;
}
:root[data-theme="dark"] .tdt-app{
  --accent2:#9DB4FF;
  --green:#4ADE80;
  --red:#FF6B6B;
}

/* These are authored as full-viewport apps: html/body carry height:100% and
   overflow:hidden, and inner panels use 100vh. That has to be undone here, but
   the first attempt over-corrected: a fixed height plus overflow:hidden — and
   `contain:paint`, which clips as well — meant anything taller than the box was
   cut off and unreachable. Whole panels were hidden below the fold of a box
   that could not scroll.

   So the app now sizes to its content and clips nothing. min-height still
   reserves space before the JS runs, which is what keeps CLS down, but it is a
   floor rather than a ceiling.

   `isolation:isolate` gives the stacking context that keeps the tools' own
   z-index values from fighting the site header, without the clipping that
   `contain:paint` brought with it. */
.tdt-app{
  position:relative;
  isolation:isolate;
  min-height:clamp(520px, 62vh, 760px);
  height:auto;
  overflow:visible;
  contain:none;
  /* Sized to the CONTAINER, never the viewport. The old
     `min(100vw - gutters, --max)` measured against the viewport while the page
     content sits in a WordPress is-layout-constrained wrapper, so the tool and
     the text around it were different widths and their edges never lined up.
     100vw also counts the scrollbar, which is what produced the horizontal
     scroll on a page tall enough to have one. */
  width:100%;
  max-width:100%;
  margin-inline:0;
  /* Clear the sticky header when jumped to, and give the tool real air above
     it rather than sitting tight under the menu bar. */
  margin-block:var(--s-7) var(--s-8);
  scroll-margin-top:96px;
  /* A much lighter capsule. The heavy glass panel plus border plus shadow read
     as a window bolted onto the page; the tool should feel like part of it. */
  background:transparent;
  border:none;
  border-radius:0;
  box-shadow:none;
  backdrop-filter:none;
  -webkit-backdrop-filter:none;
}

/* Their 100vh panels expand to fit instead of scrolling inside a fixed box. */
.tdt-app .app,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area{
  height:auto !important;
  max-height:none !important;
  min-height:0;
  overflow:visible !important;
}
.tdt-app .app{
  width:100%;
  max-width:100%;
  align-items:stretch;
  gap:var(--s-5);
}

/* Flex and grid children default to min-width:auto, which refuses to shrink
   below their content — the usual cause of horizontal overflow in a flex
   layout. This lets every panel shrink to the available width instead of
   pushing the page sideways. */
.tdt-app .app > *,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap,
.tdt-app .preview-area,
.tdt-app .gg-container,
.tdt-app .gg-container > *{
  min-width:0;
  max-width:100%;
}

/* Anything genuinely wider than the column — a code block, a wide table —
   scrolls inside its own box rather than the page. */
.tdt-app pre,
.tdt-app code,
.tdt-app .gg-export-box,
.tdt-app table{ max-width:100%; overflow-x:auto; }

/* Dialogs shipped at fixed 560-640px, which overflows a 360px phone. Cap them
   to the viewport with a gutter either side. */
.tdt-app .modal,
.tdt-app .modal-content,
.tdt-app [role="dialog"]{
  max-width:min(100% - (2 * var(--s-4)), 640px);
  box-sizing:border-box;
}

/* Canvases and SVGs should never force the layout wider than its column. */
.tdt-app canvas,
.tdt-app svg,
.tdt-app img{ max-width:100%; }

/* Air. The panels sat flush against each other inside the old box; now they
   are separate surfaces with room to breathe. */
/* ONE rule for the panel surface across all three tools. The gradient tool's
   sections are listed here rather than styled separately, so "same design
   language" is guaranteed by construction instead of by keeping two sets of
   values in sync by hand. */
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .controls-card,
.tdt-app .gg-controls-section,
.tdt-app .gg-preview-section{
  background:var(--paper);
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  box-shadow:var(--shadow);
  padding:var(--s-6);
}
.tdt-app .sidebar{ border-right:1px solid var(--line) !important; }
.tdt-app .wheel-panel{ padding:var(--s-7) var(--s-5); }

/* The wheel is the hero control and shipped at a fixed 320px.

   The first attempt used clamp(300px, 44vmin, 520px), but vmin is measured
   against the VIEWPORT, not the panel the wheel sits in — so on a normal
   window it resolved to about 300px and the wheel never grew, leaving most
   of the canvas empty above and below it.

   Sized against the panel instead: 92% of the available width, capped so it
   stays sensible on a very wide screen. aspect-ratio keeps it circular
   without needing a matching height.

   The 760px width cap doubles as a height cap (aspect-ratio 1/1), which on
   a short-but-wide viewport — 1440x900 is a common laptop size — pushed
   the bottom of the wheel ~380px below the fold. 74vh holds it to roughly
   three quarters of the visible window on screens that short, while doing
   nothing on anything taller: at 1080px height 74vh is already past 760,
   so the width-driven cap keeps winning there. */
.tdt-app .wheel-container{
  width:min(92%, 760px, 74vh) !important;
  height:auto !important;
  aspect-ratio:1 / 1;
  max-width:100%;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The wheel panel gets the leftover height, so centre the wheel in it and
   stop the padding eating the space the wheel could be using. */
.tdt-app .wheel-panel{
  padding:var(--s-4) !important;
  justify-content:center;
}

/* The palette strip was a fixed 80px, which reads as an afterthought under a
   large wheel. Taller, so the colours are actually judgeable, and the hex
   labels get room to breathe. */
.tdt-app .palette-strip{
  height:clamp(104px, 13vh, 148px) !important;
  flex-shrink:0;
}
.tdt-app .palette-strip .swatch-hex,
.tdt-app .palette-strip [class*="hex"]{
  font-size:var(--fs-xs);
  font-family:var(--font-mono);
}

/* Four tabs did not fit the rail, so "Export" was clipped. Let them shrink
   and wrap rather than overflow. */
.tdt-app .tabs{
  flex-wrap:wrap;
  overflow-x:visible;
  padding:0 var(--s-4);
}
.tdt-app .tab{
  padding:var(--s-3) var(--s-2) !important;
  white-space:nowrap;
}

/* The rails were hard 380-400px, which starved the main panel. */
.tdt-app .sidebar{
  width:clamp(320px, 30%, 420px) !important;
  min-width:0 !important;
}
.tdt-app .main-panel,
.tdt-app .preview-area{ min-width:0; }
.tdt-app--gradient-generator .preview-area{ height:min(40vh, 380px) !important; }

@media(max-width:900px){
  .tdt-app{ min-height:0; margin-block:var(--s-5) var(--s-6); }
  .tdt-app .app{ flex-direction:column; }
  .tdt-app .sidebar{ width:100% !important; }
  .tdt-app .wheel-container{
    width:min(86%, 360px) !important;
    height:auto !important;
  }
  /* 44px is the accessibility floor for touch targets. */
  .tdt-app button,
  .tdt-app .tab{ min-height:44px; }
}

/* ==========================================================================
   SHARED TOOL LAYOUT
   Appended to every tool by build.py, after the tool's own scoped CSS and
   before its per-tool _enhance.css — so it overrides the original authors'
   layout decisions, and a tool that genuinely needs to differ can still say
   so last.

   The five tools were written by different people to different assumptions.
   Measured at 1440px before this file existed:

     tool                shell   rail        canvas   container
     colour wheel        flex    365          827      1216
     contrast checker    flex    365          827      1216
     gradient            grid    341          771      1216
     CMF spec sheet      grid    320 (!)     1006      1392
     invoice             grid    684          684      1392

   Three different container widths, four different rail widths, two shell
   mechanisms, and collapse breakpoints at 900px and 1024px — so at ~1000px
   the CMF sheet was stacked while the others were still side by side. This
   normalises all of it.

   What is deliberately NOT normalised: the invoice tool stays a 50/50 split.
   Its left pane is a full form and its right pane is a document, not a
   control rail and a canvas. Forcing it into a 300px rail would be
   consistency at the cost of usability. It shares every other token.
   ========================================================================== */

.tdt-app{
  /* One rail width, fluid between a comfortable minimum and a sensible cap.
     The percentage keeps it proportional on very wide screens without ever
     letting controls dominate the canvas. */
  --tool-rail:clamp(284px, 26%, 368px);
  --tool-gap:0px;
  --tool-pad:var(--s-5);

  /* One container width, matching the site's own content column (--max) so
     the tool's edges line up with the header pill, the cross-tool nav and
     the copy below it. Two of the five were running 176px wider than
     everything else on the page. */
  width:100%;
  /* 1376px, not --max (1440) — the net width after --max's own 64px desktop
     gutter pair, same relationship as before at the old 1280/1216 pair.
     The three Elementor-built tool pages sit inside a container that
     already subtracts that gutter, so they render at 1376 no matter what
     is set here; matching the number makes this a no-op on those pages and
     keeps the two ordinary WP pages on the same edge instead of running
     wider. If --max (snippet_css_v2.php) ever changes again, this number
     has to move with it — nothing derives it automatically. */
  max-width:1376px;
  margin-inline:auto;

  /* An alias, not a duplicate. gradient_generator_enhance.css needs to point
     its own --accent at the site's --accent, but writing that directly as
     `--accent:var(--accent)` on the same selector that already redefines
     --accent is a self-reference — CSS treats it as a cycle and the whole
     chain resolves to nothing, which is exactly what was happening (see
     that file's comment). Captured here, one level up, where --accent is
     still unambiguously the site's own inherited value, so anything below
     can reach it under a name nothing else redefines. */
  --tdt-site-accent:var(--accent);
}

/* --------------------------------------------------------------- shells --
   .app covers the wheel, the contrast checker and the CMF sheet.
   minmax(0,1fr) on the canvas is load-bearing: a grid track defaults to
   min-content, so a wide table or a long unbroken string inside the canvas
   would otherwise push the whole shell past its container instead of
   scrolling inside its own box. */
.tdt-app .app{
  display:grid !important;
  grid-template-columns:var(--tool-rail) minmax(0,1fr) !important;
  flex-direction:row;
  width:100%; max-width:100%;
  height:auto; min-height:0; max-height:none;
  align-items:stretch;
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  background:var(--paper);
  overflow:hidden;
}

/* The rail: same surface and same divider in every tool. */
.tdt-app .app > .sidebar{
  width:auto; min-width:0; max-width:none;
  height:auto; max-height:none;
  background:var(--paper);
  border-right:1px solid var(--line);
  overflow:visible;
}

/* The canvas. min-height stops it collapsing shorter than the rail and
   leaving a ragged empty panel beside a tall column of controls. */
.tdt-app .app > .main-panel{
  min-width:0; width:auto;
  height:auto; max-height:none;
  min-height:520px;
  overflow:visible;
}

/* ------------------------------------------------------------- controls --
   Fields and controls inherit the site's form language rather than each
   tool's own, so a slider in the gradient tool and a slider in the wheel
   look like the same control. */
.tdt-app input[type="text"],
.tdt-app input[type="email"],
.tdt-app input[type="number"],
.tdt-app input[type="tel"],
.tdt-app input[type="date"],
.tdt-app input[type="search"],
.tdt-app select,
.tdt-app textarea{
  font-family:var(--font-sans);
  border-radius:var(--r-sm);
}

/* --------------------------------------------------------- canvas header --
   The primary export action lived in a different place in every tool: a
   sidebar tab (wheel, gradient), a row above the document (invoice), a row
   above the generated table (CMF) — and nowhere at all on the contrast
   checker, which only had per-value Copy buttons. One slot now: a header
   strip at the top of the canvas, title on the left, the export action on
   the right, same button in every tool regardless of what it triggers
   underneath. CMF and invoice already had a row roughly this shape, so
   they get this class added to their own markup rather than a new one.

   !important throughout: the gradient tool resets every descendant of its
   wrapper with `#wp-gradient-tool-wrapper * { margin:0; padding:0; }` — an
   ID selector, which outranks any number of classes regardless of source
   order. Without !important this class rendered as an unpadded, colourless
   sliver of text on that one tool while looking correct on the other four. */
.tdt-app .tdt-canvas-header{
  display:flex !important; align-items:center !important; justify-content:space-between !important;
  flex-wrap:wrap; gap:var(--s-3) !important;
  padding-bottom:var(--s-4) !important; margin-bottom:var(--s-4) !important;
  border-bottom:1px solid var(--line) !important;
}
.tdt-app .tdt-canvas-header__title{
  font-weight:var(--fw-semi); font-size:var(--fs-sm) !important; color:var(--ink) !important;
}
.tdt-app .tdt-canvas-header__actions{ display:flex !important; gap:var(--s-2) !important; flex-wrap:wrap; }
.tdt-app .tdt-export-btn{
  display:inline-flex !important; align-items:center !important; gap:6px !important;
  padding:var(--s-2) var(--s-4) !important; border-radius:var(--r-sm) !important;
  background:var(--accent) !important; color:var(--accent-ink) !important; border:1px solid transparent !important;
  font-weight:var(--fw-medium) !important; font-size:var(--fs-sm) !important; font-family:var(--font-sans);
  cursor:pointer; line-height:1.2; text-decoration:none;
}
.tdt-app .tdt-export-btn:hover{ filter:brightness(1.08); }
.tdt-app .tdt-export-btn:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

/* Responsive behaviour lives in shared_tool_responsive.css, which build.py
   appends AFTER each tool's _enhance.css. It has to load last: the enhance
   files set field heights and borders unconditionally, so a media query
   placed before them loses on source order even though it is more specific
   about when it applies. */

/* Invoice Generator — design-language adaptation.
 *
 * The tool's :root declared --accent and --border among others. Left alone
 * those would have overwritten the SITE's --accent (its blue is #3498db, ours
 * is #2454FF) on every page the tool appears on. scope_css() strips custom
 * properties out of :root, which prevents the leak but leaves every var()
 * unresolved — so they are restated here against the site's tokens.
 *
 * Two colour pairs in the original are hardcoded light-mode assumptions:
 * table headers are dark navy with #fff text, and several surfaces are literal
 * #fff. In dark mode those become white-on-white or a white slab in a dark
 * page. They use --solid/--solid-ink and --paper here, which are defined for
 * both themes. Behaviour is untouched.
 */

.tdt-app{
  --primary:    var(--ink);
  /* No --accent here. `--accent: var(--accent)` is a self-reference, which CSS
     treats as a cycle: the property becomes guaranteed-invalid inside this
     scope, so every `background:var(--accent)` fell back to transparent and the
     primary buttons rendered as bare text. The site's --accent inherits into
     .tdt-app on its own; it never needed restating. */
  --light-bg:   var(--wash);
  --border:     var(--line);
  --text:       var(--ink);
  --preview-bg: var(--paper);
  --font:       var(--font-sans);
}

/* ── Shell ──────────────────────────────────────────────────────────────── */
.tdt-app{ display:block; padding:0; background:transparent; min-height:0; height:auto; }
.tdt-app #invoice-tool{
  max-width:100%; background:transparent; padding:0;
  box-shadow:none; border-radius:0; gap:var(--s-5);
  font-family:var(--font-sans); color:var(--ink);
}

/* ── Form side ──────────────────────────────────────────────────────────── */
.tdt-app #invoice-tool h2{
  font-family:var(--font-display); font-size:var(--fs-lg);
  font-weight:var(--fw-semi); letter-spacing:var(--ls-heading);
  color:var(--ink); border-bottom:1px solid var(--line); padding-bottom:var(--s-3);
}
.tdt-app #invoice-tool fieldset{
  background:var(--paper); border:1px solid var(--line);
  border-radius:var(--r-lg); padding:var(--s-4) var(--s-4) var(--s-2);
  margin-bottom:var(--s-4);
}
.tdt-app #invoice-tool legend{
  font-family:var(--font-display); font-weight:var(--fw-semi);
  font-size:var(--fs-sm); color:var(--ink); padding:0 var(--s-2);
}
.tdt-app #invoice-tool label{
  font-size:var(--fs-2xs); font-weight:var(--fw-semi);
  letter-spacing:var(--ls-caps); text-transform:uppercase; color:var(--faint);
}
.tdt-app #invoice-tool input,
.tdt-app #invoice-tool textarea{
  background:var(--wash); border:1px solid var(--control-line);
  border-radius:var(--r-sm); color:var(--ink);
  font-family:var(--font-sans); font-size:var(--fs-sm); min-height:40px;
}
.tdt-app #invoice-tool input:focus,
.tdt-app #invoice-tool textarea:focus{
  outline:none; border-color:var(--accent); background:var(--paper);
  box-shadow:0 0 0 3px rgba(36,84,255,.12);
}
.tdt-app #invoice-tool input::placeholder,
.tdt-app #invoice-tool textarea::placeholder{ color:var(--faint); }

/* Line-item table. --solid/--solid-ink is the site's guaranteed-contrast
   pair, so the header reads correctly in both themes rather than being navy
   with white text regardless of background. */
.tdt-app #invoice-tool table{ background:transparent; }
.tdt-app #invoice-tool table th,
.tdt-app #invoice-tool table td{
  border:1px solid var(--line); color:var(--ink); vertical-align:middle;
}
.tdt-app #invoice-tool table th{
  background:var(--solid); color:var(--solid-ink);
  font-size:var(--fs-2xs); font-weight:var(--fw-semi);
  letter-spacing:var(--ls-caps); text-transform:uppercase;
}
.tdt-app #invoice-tool table input{ margin-bottom:0; min-height:36px; }
.tdt-app #invoice-tool .item-amount{ color:var(--ink); font-weight:var(--fw-semi); }

.tdt-app #invoice-tool .remove-row{
  background:rgba(180,35,24,.10); color:var(--red,#B42318);
  border-radius:var(--r-sm); min-width:32px; min-height:32px;
}
.tdt-app #invoice-tool .remove-row:hover{ background:rgba(180,35,24,.20); }

.tdt-app #invoice-tool .btn{
  font-family:var(--font-sans); font-size:var(--fs-sm); font-weight:var(--fw-semi);
  background:var(--accent); color:var(--accent-ink); border-radius:999px;
  min-height:44px; padding:0 20px;
  display:inline-flex; align-items:center; justify-content:center;
}
.tdt-app #invoice-tool .btn:hover{ opacity:.88; }
.tdt-app #invoice-tool .btn.secondary{
  background:var(--paper); color:var(--ink); border:1px solid var(--control-line);
}
.tdt-app #invoice-tool .btn.secondary:hover{ background:var(--wash); opacity:1; }
.tdt-app #invoice-tool .btn:focus-visible{ outline:2px solid var(--accent); outline-offset:2px; }

.tdt-app #invoice-tool .totals-inputs label{ text-transform:none;
  font-size:var(--fs-sm); color:var(--ink-2); letter-spacing:0; }

/* ── Preview side ───────────────────────────────────────────────────────── */
.tdt-app #invoice-tool .invoice-preview{
  background:var(--paper); border:1px solid var(--line);
  border-radius:var(--r-lg); box-shadow:none; padding:var(--s-5);
  color:var(--ink);
}
/* Print and Reset repeated at the top of the preview, so both are reachable
   without scrolling back up to the form. The generic .btn{display:none} print
   rule already hides these — no extra print CSS needed here. */
.tdt-app #invoice-tool .preview-toolbar{
  display:flex; gap:var(--s-2); margin-bottom:var(--s-4);
}
.tdt-app #invoice-tool .preview-toolbar .btn{
  min-height:40px; padding:0 16px; font-size:var(--fs-xs);
}
.tdt-app #invoice-tool .invoice-preview h3{
  font-family:var(--font-display); font-size:var(--fs-lg);
  font-weight:var(--fw-bold); letter-spacing:var(--ls-caps); color:var(--ink);
}
.tdt-app #invoice-tool .preview-header{ border-bottom:1px solid var(--line); }
.tdt-app #invoice-tool .preview-company{
  font-family:var(--font-display); color:var(--ink); font-weight:var(--fw-semi);
}
.tdt-app #invoice-tool .preview-table th,
.tdt-app #invoice-tool .preview-table td{ border:1px solid var(--line); color:var(--ink); }
.tdt-app #invoice-tool .preview-table th{ background:var(--solid); color:var(--solid-ink); }
.tdt-app #invoice-tool .preview-totals tr.total-row td{
  border-top:1px solid var(--ink); color:var(--ink); font-weight:var(--fw-bold);
}
.tdt-app #invoice-tool .preview-notes{
  background:var(--wash); border:1px solid var(--line);
  border-radius:var(--r-sm); color:var(--ink-2);
}

/* ── Print ──────────────────────────────────────────────────────────────
   History: the tool's own original CSS hid the page with
   `body * { visibility:hidden }`, revealing only the preview — but build.py
   scopes a tool's own CSS under .tdt-app, so `body` became `.tdt-app`, and
   that rule could never reach the site header/footer outside it. The next
   version named the site chrome explicitly instead: .site-header,
   .tdt-footer, .tdt-consent, and so on.

   That named list is exactly the problem being fixed now. Two blocks were
   added to this page after that list was written — the cross-tool switcher
   (.tdt-app-switch) and the copy/FAQ block below the tool (.tdt-toolcopy) —
   and neither was in the list, so printing included both: the tab row and a
   few hundred words of marketing copy above and below the actual invoice.
   Enumerating page sections is guaranteed to fall out of date again the next
   time a block is added anywhere on this template.

   Inverted instead: hide everything, then reveal only the chain of ancestors
   that actually leads to the invoice, using :has() so it does not matter how
   many wrapper divs the theme puts in between or what gets added later
   elsewhere on the page. Anything that is not on that chain — chrome, the
   switcher, the copy block, the form, the buttons — is display:none, which
   removes it from layout entirely (not merely invisible), so there is no
   leftover blank space or stray page. */
/* Chrome (and most Chromium browsers) prints a date/title header and a
   page-number footer by default, in the page's own margin area — that is
   the "watermark" a user reported seeing on the exported PDF. There is no
   CSS to target that text directly; it is not part of the document. But
   with the page margin removed entirely, Chrome has nowhere left to draw
   it and stops rendering it. Firefox and Safari handle this differently
   and may still show their own header/footer regardless of what the page
   does — that toggle lives in the browser's own print dialog, outside the
   page's control. Real page margin restored below as padding on the
   invoice itself, so content still sits clear of the physical paper edge. */
@page{ margin:0; }

@media print{
  body *{ display:none !important; }
  /* :has() only matches STRICT descendants. #invoice-tool .invoice-preview as
     the argument requires a descendant matching #invoice-tool, and an
     element can never be a descendant of itself — so #invoice-tool, tested
     against its own rule, came back false and stayed display:none, taking
     .invoice-preview down with it despite the rule below explicitly
     reverting it (a display:none parent removes the child's box regardless
     of the child's own display value). Verified live via .matches() before
     and after this fix. .invoice-preview alone has no such self-reference
     and is unambiguous on this page. */
  body :has(.invoice-preview){ display:block !important; }
  #invoice-tool .invoice-preview,
  #invoice-tool .invoice-preview *{ display:revert !important; }
  /* The Print/Reset buttons live INSIDE .invoice-preview (added later, at the
     top of the preview, so both are reachable without scrolling back to the
     form) — so the blanket revert above reveals them too. They currently end
     up display:none anyway, but only because the tool's own original CSS
     happens to hide .btn at higher specificity than the revert rule. That is
     an accident of two unrelated stylesheets, not a guarantee; if that
     original rule is ever touched, these silently start printing. Hidden
     explicitly here so correctness does not depend on winning a specificity
     race against code this file does not own. */
  #invoice-tool .preview-toolbar{ display:none !important; }
  /* Same accident, different element: with no logo URL entered, the tool's
     own JS sets style="display:none" on #preview-logo (src stays "", which
     an <img> resolves to the current page's own URL) — an inline style, no
     !important. The blanket revert above outranks it (stylesheet
     !important beats a non-important inline style regardless of origin),
     so an empty logo slot came back as a broken-image icon on the printed
     invoice. Re-hidden here, specifically only when src is actually empty,
     so a real logo still prints. */
  #invoice-tool .invoice-preview img.preview-logo[src=""]{ display:none !important; }

  #invoice-tool .invoice-preview{
    /* The tool's own CSS positions this absolutely for its own visibility-
       hack technique. Not wanted here: an absolutely positioned box does not
       participate in normal print pagination, so an invoice with enough line
       items to run to a second page would not paginate correctly. !important
       beats it outright regardless of which rule is more specific. */
    position:static !important; left:auto !important; top:auto !important;
    border:none !important; border-radius:0 !important; box-shadow:none !important;
    /* Stands in for the page margin @page{margin:0} above removes. */
    padding:12mm !important;
  }
  #invoice-tool .preview-table th{
    -webkit-print-color-adjust:exact !important; print-color-adjust:exact !important;
  }
  /* A line item splitting across a page break is the classic printed-invoice
     defect this is worth guarding against directly. */
  #invoice-tool .preview-table tr{ break-inside:avoid; }
}

/* :has() has shipped in every evergreen browser since late 2023, which is
   effectively all real-world print traffic — but the rule above degrades to
   "prints the whole page" rather than failing closed if a browser somehow
   lacks it, so the previous named-list approach stays as a fallback. Kept in
   sync with the two blocks that were missing: .tdt-app-switch and
   .tdt-toolcopy. */
@supports not selector(:has(a)){
  @media print{
    .site-header, .tdt-footer, .tdt-share, .tdt-related-posts,
    .tdt-newsletter, .tdt-consent, .tdt-app-switch, .tdt-toolcopy,
    .tdt-app #invoice-tool .invoice-form,
    .tdt-app #invoice-tool .preview-toolbar{ display:none !important; }
    .tdt-app #invoice-tool{ display:block; }
  }
}

/* ── Responsive ─────────────────────────────────────────────────────────── */
/* Kept as a 50/50 split, not a rail: the left pane is a full form and the
   right is a document. Aligned to the shared 920px collapse so it stacks at
   the same width as every other tool. */
.tdt-app #invoice-tool{
  grid-template-columns:minmax(0,1fr) minmax(0,1fr);
  align-items:start;
}
/* minmax(0,1fr) above sizes the grid TRACKS correctly, but a grid ITEM's
   own min-width still defaults to auto (its content's min-content size)
   regardless of how its track is sized — the track can be narrow while
   the item placed in it still overflows that track. .invoice-form and
   .invoice-preview are those items; without this they were the reason
   the whole page grew a horizontal scrollbar on narrow screens instead
   of the six-column line-item table scrolling in its own box the way
   the rule below intends. Same root cause the other four tools already
   had a fix for (build.py's .app > * rule) that invoice's own #invoice-
   tool grid was never covered by, since it doesn't use the shared .app
   shell class. */
.tdt-app #invoice-tool .invoice-form,
.tdt-app #invoice-tool .invoice-preview{ min-width:0; }
/* fieldset is a second, independent source of the same failure: browsers
   give it an intrinsic minimum width based on its content regardless of
   any ancestor's min-width:0, a long-standing cross-browser quirk (not a
   flex/grid-specific one). Confirmed live: with only the fix above,
   #invoice-tool's own children correctly stopped forcing the layout
   viewport wider, but each individual fieldset (Your Company, Bill To,
   Totals & Notes) still did — the six-input line-item table lives inside
   one of them. */
.tdt-app #invoice-tool fieldset{ min-width:0; }
@media(max-width:920px){
  .tdt-app #invoice-tool{ grid-template-columns:minmax(0,1fr); }
}
@media(max-width:640px){
  /* The line-item table has six columns and cannot usefully shrink further;
     let it scroll in its own box rather than crushing the inputs. */
  .tdt-app #invoice-tool #items-table{ display:block; overflow-x:auto;
    -webkit-overflow-scrolling:touch; max-width:100%; }
  .tdt-app #invoice-tool #items-table input{ min-width:72px; }
  /* The document preview's own line-item table had no mobile handling at
     all — no min-width floor on its cells (so it never looked "broken"
     the way a bare unstyled table would), but no overflow-x:auto either,
     so it silently pushed the page wide the same way #items-table did
     before the rule above. Wrapped the same way, on the table itself
     since .preview-table has no dedicated container element to target. */
  .tdt-app #invoice-tool .preview-table{ display:block; overflow-x:auto;
    -webkit-overflow-scrolling:touch; max-width:100%; }
}

/* ── Width, deliberately narrower than the other tools ────────────────────
   The other four tools use the full shell (shared_tool_layout.css,
   1376px) because a canvas benefits from the room. Invoice is a form next
   to a portrait document, not a canvas — at the full width its inputs and
   the page preview were reported as reading too wide/spread out. Capped
   at the theme's own --wp--style--global--wide-size (1100px), the same
   token WordPress itself uses for "wider than body text, not edge to
   edge" elsewhere on the site, rather than an arbitrary number. */
.tdt-app--invoice-generator{
  max-width:min(100%, var(--wp--style--global--wide-size, 1100px)) !important;
}

/* ==========================================================================
   SHARED TOOL RESPONSIVE — appended LAST, after every tool's _enhance.css.

   Why last, and not merged into shared_tool_layout.css: the enhance files
   set things like `.form-group input{ min-height:40px; font-size:13px }`
   with no media query. A breakpoint rule of equal specificity placed before
   them loses on source order, so the phone sizing silently did nothing —
   measured 20 fields under 44px and a 13px font on a 390px viewport even
   though the rules existed.

   Everything here is a floor, not a redesign: a tool may set whatever it
   likes for desktop, but below these widths the ergonomics win.
   ========================================================================== */

/* --------------------------------------------------------------- tablet -- */
@media(max-width:920px){
  /* The collapse itself. One breakpoint for all five, so nothing is stacked
     on a screen where its neighbour is still side by side. !important
     because the base rule it overrides is itself !important — it has to be,
     to beat the tools' own inline-authored layouts. */
  .tdt-app .app,
  .tdt-app .gg-container{
    grid-template-columns:minmax(0,1fr) !important;
  }
  .tdt-app #invoice-tool{
    grid-template-columns:minmax(0,1fr) !important;
  }

  /* Stacked: the rail is now a full-width band, so its right edge would be a
     stray vertical line down the middle of nothing. */
  .tdt-app .app > .sidebar,
  .tdt-app .sidebar{
    border-right:none !important;
    border-bottom:1px solid var(--line) !important;
    max-height:none !important;
    overflow:visible !important;
  }
  .tdt-app .app > .main-panel{ min-height:0 !important; }
}

/* ---------------------------------------------------------------- phone -- */
@media(max-width:640px){
  /* 44px is the tap-target floor; 16px is the point below which iOS Safari
     zooms the whole page when a field is focused, which then leaves the user
     scrolled sideways on a layout that was fine. */
  .tdt-app input:not([type="color"]):not([type="range"]):not([type="checkbox"]):not([type="radio"]),
  .tdt-app select,
  .tdt-app textarea{
    min-height:44px !important;
    font-size:16px !important;
  }

  /* Dense in-table inputs are the exception: forcing 16px there would blow
     the column widths apart. They stay compact but keep the tap height. */
  .tdt-app table input{
    font-size:14px !important;
    min-height:40px !important;
  }

  /* Wide content scrolls inside its own box. The page itself must never
     scroll sideways. */
  .tdt-app .table-scroll,
  .tdt-app #items-table{
    max-width:100%;
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
  }

  /* Panels get their padding back down to something proportional to a
     360-400px screen rather than a desktop rail. */
  .tdt-app .sidebar,
  .tdt-app .main-panel{ padding:var(--s-4) !important; }
}
TDT_INVOICE_GENERATOR_CSS
,
			'html' => <<<'TDT_INVOICE_GENERATOR_HTML'
<div id="invoice-tool">

  <!-- FORM SECTION -->
  <div class="invoice-form">
    <h2>Create Invoice</h2>
    <form id="invoice-form" onsubmit="return false;">
      <!-- Company Info -->
      <fieldset>
        <legend>Your Company</legend>
        <label for="logo-url">Logo URL (optional)</label>
        <input type="text" id="logo-url" placeholder="https://example.com/logo.png">
        <div class="form-row">
          <div>
            <label for="company-name">Company Name *</label>
            <input type="text" id="company-name" value="My Company">
          </div>
          <div>
            <label for="company-email">Email</label>
            <input type="email" id="company-email" placeholder="info@company.com">
          </div>
        </div>
        <label for="company-address">Address</label>
        <input type="text" id="company-address" placeholder="123 Main St, City, Country">
        <div class="form-row">
          <div>
            <label for="company-phone">Phone</label>
            <input type="tel" id="company-phone" placeholder="+1 234 567 890">
          </div>
        </div>
      </fieldset>

      <!-- Client Info -->
      <fieldset>
        <legend>Bill To</legend>
        <label for="client-name">Client Name *</label>
        <input type="text" id="client-name" placeholder="Client Name">
        <label for="client-email">Client Email</label>
        <input type="email" id="client-email" placeholder="client@email.com">
        <label for="client-address">Client Address</label>
        <input type="text" id="client-address" placeholder="Address">
      </fieldset>

      <!-- Invoice Details -->
      <fieldset>
        <legend>Invoice Details</legend>
        <div class="form-row three">
          <div>
            <label for="invoice-number">Invoice Number</label>
            <input type="text" id="invoice-number" value="INV-0001">
          </div>
          <div>
            <label for="invoice-date">Date</label>
            <input type="date" id="invoice-date">
          </div>
          <div>
            <label for="due-date">Due Date</label>
            <input type="date" id="due-date">
          </div>
        </div>
        <div class="form-row">
          <div>
            <label for="currency">Currency</label>
            <input type="text" id="currency" value="$" style="width:80px;">
          </div>
        </div>
      </fieldset>

      <!-- Line Items -->
      <fieldset>
        <legend>Line Items</legend>
        <table id="items-table">
          <thead>
            <tr>
              <th>Description</th>
              <th>Qty</th>
              <th>Unit Price</th>
              <th>Tax %</th>
              <th>Amount</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="items-body">
            <!-- Rows added by JS -->
          </tbody>
        </table>
        <button type="button" class="btn secondary" id="add-row">+ Add Item</button>
      </fieldset>

      <!-- Totals & Notes -->
      <fieldset>
        <legend>Totals &amp; Notes</legend>
        <div class="totals-inputs">
          <label for="discount">Discount:</label>
          <input type="number" id="discount" min="0" step="0.01" value="0">
          <span style="margin-left:10px;">(amount subtracted after tax)</span>
        </div>
        <label for="notes">Notes / Terms</label>
        <textarea id="notes" rows="3" placeholder="Payment due within 30 days..."></textarea>
      </fieldset>
    </form>
  </div>

  <!-- PREVIEW SECTION -->
  <div class="invoice-preview" id="invoice-preview">
    <div class="preview-toolbar">
      <button type="button" class="btn tdt-export-btn" id="previewPrintBtn">🖨 Print / Save PDF</button>
      <button type="button" class="btn secondary" id="previewResetBtn">Reset</button>
    </div>
    <h3>INVOICE</h3>
    <div class="preview-header">
      <div>
        <img class="preview-logo" id="preview-logo" src="" alt="Logo" style="display:none;">
        <div class="preview-company" id="preview-company-name"></div>
        <div id="preview-company-address"></div>
        <div id="preview-company-email"></div>
        <div id="preview-company-phone"></div>
      </div>
      <div class="preview-details">
        <div>
          <strong>Invoice #:</strong> <span id="preview-invoice-number"></span><br>
          <strong>Date:</strong> <span id="preview-invoice-date"></span><br>
          <strong>Due Date:</strong> <span id="preview-due-date"></span>
        </div>
      </div>
    </div>
    <div class="preview-client">
      <strong>Bill To:</strong><br>
      <span id="preview-client-name"></span><br>
      <span id="preview-client-address"></span><br>
      <span id="preview-client-email"></span>
    </div>
    <table class="preview-table">
      <thead>
        <tr>
          <th>Description</th>
          <th>Qty</th>
          <th>Unit Price</th>
          <th>Tax %</th>
          <th class="amount">Amount</th>
        </tr>
      </thead>
      <tbody id="preview-items-body"></tbody>
    </table>
    <div class="preview-totals">
      <table>
        <tr><td>Subtotal:</td><td id="preview-subtotal">0.00</td></tr>
        <tr><td>Tax:</td><td id="preview-tax">0.00</td></tr>
        <tr><td>Discount:</td><td id="preview-discount">0.00</td></tr>
        <tr class="total-row"><td>Total:</td><td id="preview-total">0.00</td></tr>
      </table>
    </div>
    <div class="preview-notes" id="preview-notes" style="display:none;"></div>
  </div>
</div>
TDT_INVOICE_GENERATOR_HTML
,
			'js' => <<<'TDT_INVOICE_GENERATOR_JS'
/* Clipboard.
   All three tools call navigator.clipboard.writeText(...) with no .catch(),
   which fails silently. tdtCopy adds three things that matter:

     1. A real fallback. The async API rejects for ordinary reasons — an
        unfocused document, a permissions policy, an insecure context.
     2. Honest reporting. The tools call .then(() => showToast('Copied!')),
        so a shim that merely resolves(false) still claims success. When both
        methods fail this rejects, so the toast does not lie.
     3. A last resort that always works: select the text so the visitor can
        press the shortcut themselves, and say so. */
function tdtCopy(text){
  text = String(text == null ? '' : text);

  function legacy(){
    try{
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly','');
      ta.style.cssText = 'position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var ok = document.execCommand('copy');
      document.body.removeChild(ta);
      return ok;
    }catch(e){ return false; }
  }

  /* An unfocused document is the most common reason writeText rejects. */
  try{ window.focus(); }catch(e){}

  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text)
      .then(function(){ return true; })
      .catch(function(){
        if (legacy()) { return true; }
        return Promise.reject(new Error('clipboard unavailable'));
      });
  }
  if (legacy()) { return Promise.resolve(true); }
  return Promise.reject(new Error('clipboard unavailable'));
}

/* When a copy genuinely cannot happen, select the source text so the visitor
   can copy it by hand, and tell them — rather than showing a success toast
   for something that did not occur. */
window.addEventListener('DOMContentLoaded', function(){
  var app = document.querySelector('.tdt-app');
  if (!app) { return; }
  app.addEventListener('click', function(e){
    var btn = e.target.closest('button');
    if (!btn) { return; }
    var label = (btn.textContent || '').toLowerCase();
    if (label.indexOf('copy') === -1) { return; }
    setTimeout(function(){
      if (!window.__tdtCopyFailed) { return; }
      window.__tdtCopyFailed = false;
      var out = app.querySelector('#ggCssOutput, .gg-export-box, pre, code');
      if (!out) { return; }
      try{
        var r = document.createRange();
        r.selectNodeContents(out);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(r);
      }catch(err){}
    }, 60);
  }, true);
});

/* A detached <a download> click is unreliable in Chrome and a no-op in
   Firefox. The element has to be in the document. */
function tdtDownload(href, filename){
  var a=document.createElement('a');
  a.href=href; a.download=filename; a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){ if(a.parentNode){ a.parentNode.removeChild(a); } }, 0);
}


(function() {
  const currencyInput = document.getElementById('currency');
  const discountInput = document.getElementById('discount');
  const itemsBody = document.getElementById('items-body');
  const previewItemsBody = document.getElementById('preview-items-body');

  // Helper: get all line items from form
  function getLineItems() {
    const rows = itemsBody.querySelectorAll('tr');
    const items = [];
    rows.forEach(row => {
      const desc = row.querySelector('.item-desc').value.trim() || 'Item';
      /* The qty/price inputs carry min="0", but that only disables the
         spinner arrows below zero -- typing or pasting a negative number
         directly is still accepted and flowed straight into the totals
         (a -5 quantity at $10 produced a -$50.00 subtotal line, visible
         even after the final total itself was floored at 0 separately).
         Clamped here, the one place every downstream total reads from. */
      const qty = Math.max(0, parseFloat(row.querySelector('.item-qty').value) || 0);
      const price = Math.max(0, parseFloat(row.querySelector('.item-price').value) || 0);
      const taxRate = Math.max(0, parseFloat(row.querySelector('.item-tax').value) || 0);
      const amount = qty * price;
      const taxAmount = amount * taxRate / 100;
      items.push({ desc, qty, price, taxRate, amount, taxAmount });
    });
    return items;
  }

  // Helper: format number as currency string
  function formatMoney(num, currency) {
    return currency + num.toFixed(2);
  }

  // Update preview and totals
  function updatePreview() {
    const currency = currencyInput.value || '$';
    const discount = parseFloat(discountInput.value) || 0;

    // Company
    const logoUrl = document.getElementById('logo-url').value.trim();
    const logoImg = document.getElementById('preview-logo');
    if (logoUrl) {
      logoImg.src = logoUrl;
      logoImg.style.display = 'block';
    } else {
      logoImg.style.display = 'none';
    }
    document.getElementById('preview-company-name').textContent = document.getElementById('company-name').value || 'Company Name';
    document.getElementById('preview-company-address').textContent = document.getElementById('company-address').value;
    document.getElementById('preview-company-email').textContent = document.getElementById('company-email').value;
    document.getElementById('preview-company-phone').textContent = document.getElementById('company-phone').value;

    // Client
    document.getElementById('preview-client-name').textContent = document.getElementById('client-name').value || 'Client Name';
    document.getElementById('preview-client-address').textContent = document.getElementById('client-address').value;
    document.getElementById('preview-client-email').textContent = document.getElementById('client-email').value;

    // Invoice details
    document.getElementById('preview-invoice-number').textContent = document.getElementById('invoice-number').value;
    document.getElementById('preview-invoice-date').textContent = document.getElementById('invoice-date').value;
    document.getElementById('preview-due-date').textContent = document.getElementById('due-date').value;

    // Items
    const items = getLineItems();
    let subtotal = 0;
    let taxTotal = 0;
    previewItemsBody.innerHTML = '';
    items.forEach(item => {
      subtotal += item.amount;
      taxTotal += item.taxAmount;
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${escapeHtml(item.desc)}</td>
        <td>${item.qty}</td>
        <td>${formatMoney(item.price, currency)}</td>
        <td>${item.taxRate}%</td>
        <td class="amount">${formatMoney(item.amount + item.taxAmount, currency)}</td>
      `;
      previewItemsBody.appendChild(tr);
    });

    // Update line item amount cells in form
    itemsBody.querySelectorAll('tr').forEach((row, index) => {
      const item = items[index];
      if (item) {
        row.querySelector('.item-amount').textContent = formatMoney(item.amount + item.taxAmount, currency);
      }
    });

    // Totals
    // A discount bigger than subtotal+tax produced a negative total (e.g.
    // -$9989.00 on a $10 invoice with a fat-fingered 9999 discount) --
    // nonsensical on a document meant to bill someone. Floored at 0; a
    // discount that fully covers the invoice just makes it free, which is
    // the legitimate case a discount that size actually means.
    const total = Math.max(0, subtotal + taxTotal - discount);
    document.getElementById('preview-subtotal').textContent = formatMoney(subtotal, currency);
    document.getElementById('preview-tax').textContent = formatMoney(taxTotal, currency);
    document.getElementById('preview-discount').textContent = formatMoney(discount, currency);
    document.getElementById('preview-total').textContent = formatMoney(total, currency);

    // Notes
    const notes = document.getElementById('notes').value;
    const notesDiv = document.getElementById('preview-notes');
    if (notes.trim()) {
      notesDiv.textContent = notes;
      notesDiv.style.display = 'block';
    } else {
      notesDiv.style.display = 'none';
    }
  }

  // Simple escape for HTML
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // Add a new line item row
  function addRow() {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><input type="text" class="item-desc" placeholder="Description" value="Item"></td>
      <td><input type="number" class="item-qty" value="1" min="0" step="any"></td>
      <td><input type="number" class="item-price" value="0.00" min="0" step="0.01"></td>
      <td><input type="number" class="item-tax" value="0" min="0" step="0.01"></td>
      <td class="item-amount">0.00</td>
      <td><button type="button" class="remove-row">✕</button></td>
    `;
    itemsBody.appendChild(tr);
    updatePreview();
    tdtSaveInvoiceState();
    return tr;
  }

  // Remove a line item row
  function removeRow(btn) {
    const tr = btn.closest('tr');
    if (itemsBody.children.length > 1) {
      tr.remove();
      updatePreview();
      tdtSaveInvoiceState();
    } else {
      alert('At least one item is required.');
    }
  }

  // Event delegation for items table
  itemsBody.addEventListener('input', updatePreview);
  itemsBody.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-row')) {
      removeRow(e.target);
    }
  });

  document.getElementById('add-row').addEventListener('click', addRow);

  // Attach input listeners to all form fields
  const form = document.getElementById('invoice-form');
  form.addEventListener('input', updatePreview);
  // Separate 'change' listener for persistence, deliberately not folded into
  // the 'input' listener above: 'input' fires on every keystroke, which
  // would write to localStorage on every character typed. 'change' fires
  // once, when a field is committed (blur after edit, or a date/number
  // picker closing) — the same commit-not-keystroke convention used for the
  // swatch tray elsewhere in this suite.
  form.addEventListener('change', tdtSaveInvoiceState);

  // Print and Reset are duplicated at the top of the preview (task: "print
  // and clear buttons on top of the generated bill") — both pairs share the
  // same handlers rather than duplicating logic.
  function doPrint() { window.print(); }
  function doReset() {
    if (confirm('Reset all fields?')) {
      if (typeof window.tdtClearState === 'function') { window.tdtClearState('invoice-generator'); }
      location.reload();
    }
  }
  document.getElementById('previewPrintBtn').addEventListener('click', doPrint);
  document.getElementById('previewResetBtn').addEventListener('click', doReset);

  /* ---- Persist working state across navigation (thedesigntools.site) ----
     A filled-in invoice — company details, client, several line items — is
     real work, same as a CMF sheet full of parts. Losing it to a followed
     link with no warning is the same failure in a different tool. Line
     items are DOM rows, not a JS array the way the other tools keep state,
     so they are read from and written back to the DOM directly rather than
     through a separate model. */
  var TDT_INVOICE_FIELD_IDS = ['logo-url','company-name','company-email','company-address',
    'company-phone','client-name','client-email','client-address','invoice-number',
    'invoice-date','due-date','currency','discount','notes'];

  function tdtSaveInvoiceState(){
    if (typeof window.tdtSaveState !== 'function') { return; }
    var fields = {};
    TDT_INVOICE_FIELD_IDS.forEach(function(id){
      var el = document.getElementById(id);
      if (el) { fields[id] = el.value; }
    });
    var items = getLineItems().map(function(item){
      // Only the raw inputs — amount/taxAmount are always derived, never
      // stored, same as the tool's own model already treats them.
      return { desc: item.desc, qty: item.qty, price: item.price, taxRate: item.taxRate };
    });
    window.tdtSaveState('invoice-generator', { fields: fields, items: items });
  }

  function tdtRestoreInvoiceState(saved){
    TDT_INVOICE_FIELD_IDS.forEach(function(id){
      if (saved.fields && Object.prototype.hasOwnProperty.call(saved.fields, id)) {
        var el = document.getElementById(id);
        if (el) { el.value = saved.fields[id]; }
      }
    });
    itemsBody.innerHTML = '';
    var items = Array.isArray(saved.items) && saved.items.length ? saved.items : [{}];
    items.forEach(function(item){
      var tr = addRow();
      if (!tr) { return; }
      if (item.desc  !== undefined) { tr.querySelector('.item-desc').value  = item.desc; }
      if (item.qty   !== undefined) { tr.querySelector('.item-qty').value   = item.qty; }
      if (item.price !== undefined) { tr.querySelector('.item-price').value = item.price; }
      if (item.taxRate !== undefined) { tr.querySelector('.item-tax').value = item.taxRate; }
    });
    updatePreview();
    /* addRow() auto-saves internally as each row is created, but that save
       fires BEFORE this loop overwrites the row's default values with the
       restored ones — programmatic .value assignment fires no event, so
       nothing re-saves afterward on its own. Without this, the persisted
       snapshot would end the restore one row behind the screen (each save
       during the loop reflects the row just BEFORE it was filled in), until
       the user's next edit happened to resync it. Explicit final save
       closes that gap immediately rather than leaving it to chance. */
    tdtSaveInvoiceState();
  }

  var tdtSavedInvoice = (typeof window.tdtLoadState === 'function')
    ? window.tdtLoadState('invoice-generator') : null;

  if (tdtSavedInvoice) {
    tdtRestoreInvoiceState(tdtSavedInvoice);
  } else {
    // Fresh visitor: exactly the original behaviour — one empty starter row
    // and today's date in both date fields.
    addRow();
    var today = new Date().toISOString().split('T')[0];
    document.getElementById('invoice-date').value = today;
    document.getElementById('due-date').value = today;
    updatePreview();
  }
})();
TDT_INVOICE_GENERATOR_JS
,
		),
	);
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
