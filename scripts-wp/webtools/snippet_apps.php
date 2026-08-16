<?php
/**
 * Interactive tools — palette generator, contrast checker, gradient generator.
 *
 * All three run entirely client-side: no uploads, no file inputs, no network
 * calls, nothing persisted server-side. The only storage any of them touches is
 * the visitor's own localStorage (palette history), which never leaves the
 * device.
 *
 * Integration notes that matter if you edit this:
 *
 *  - The tools were authored against this site's design tokens, so their own
 *    :root / [data-theme] token blocks were stripped at build time. They
 *    inherit --font-sans, --fs-*, --accent and the rest from snippet 9, which
 *    is why they follow the site's light/dark automatically.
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
		'palette-generator' => array(
			'title' => 'Color Palette Generator',
			'h1'    => 'Colour palette generator',
			'desc'  => 'Generate harmonious colour palettes from any base colour. Seven harmony rules, WCAG contrast checks and one-click CSS export. Free, no signup.',
			'lede'  => 'Pick a base colour, choose a harmony rule, and get a balanced palette with contrast data and copy-ready CSS. Everything runs in your browser.',
			'css' => <<<'TDT_PALETTE_GENERATOR_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{box-sizing:border-box;margin:0;padding:0}.tdt-app, .tdt-app{height:100%;font-family:var(--font-sans);background:var(--canvas);color:var(--ink);overflow:hidden}.tdt-app{display:flex}.tdt-app ::-webkit-scrollbar{width:6px}.tdt-app ::-webkit-scrollbar-track{background:transparent}.tdt-app ::-webkit-scrollbar-thumb{background:var(--line);border-radius:3px}.tdt-app .theme-toggle{position:fixed;top:var(--s-4);right:var(--s-4);z-index:50;width:36px;height:36px;border-radius:var(--r-sm);background:var(--paper);border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s var(--ease-spring);font-size:16px}.tdt-app .theme-toggle:hover{background:var(--wash);color:var(--ink)}.tdt-app .sidebar{width:var(--sidebar-w);min-width:var(--sidebar-w);height:100vh;background:var(--paper);display:flex;flex-direction:column;border-right:1px solid var(--line);overflow-y:auto;z-index:10}.tdt-app .sidebar-header{padding:var(--s-6) var(--s-5) 0}.tdt-app .sidebar-header h1{font-family:var(--font-display);font-size:var(--fs-xl);font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-1)}.tdt-app .sidebar-header p{font-size:var(--fs-sm);color:var(--sub);line-height:var(--lh-body);margin-bottom:var(--s-5)}.tdt-app .tabs{display:flex;gap:0;border-bottom:1px solid var(--line);padding:0 var(--s-5);overflow-x:auto}.tdt-app .tab{padding:var(--s-3) var(--s-3);font-size:var(--fs-sm);font-weight:var(--fw-medium);color:var(--faint);cursor:pointer;border-bottom:2px solid transparent;transition:all .2s var(--ease-spring);display:flex;align-items:center;gap:6px;white-space:nowrap}.tdt-app .tab:hover{color:var(--ink-2)}.tdt-app .tab.active{color:var(--ink);border-bottom-color:var(--accent)}.tdt-app .tab svg{width:16px;height:16px}.tdt-app .wheel-section{flex:1;display:flex;flex-direction:column;align-items:center;padding:var(--s-5)}.tdt-app .wheel-wrap{position:relative;width:280px;height:280px}.tdt-app .wheel-wrap svg{width:100%;height:100%}.tdt-app .harmony-section{padding:var(--s-3) var(--s-5) var(--s-5);border-top:1px solid var(--line)}.tdt-app .harmony-label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi)}.tdt-app .harmony-row{display:flex;gap:var(--s-2);flex-wrap:wrap}.tdt-app .harmony-btn{width:40px;height:40px;border-radius:var(--r-sm);background:var(--wash);border:2px solid transparent;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .15s var(--ease-spring)}.tdt-app .harmony-btn:hover{background:var(--line-2)}.tdt-app .harmony-btn.active{border-color:var(--accent);background:var(--wash)}.tdt-app .harmony-btn svg{width:20px;height:20px;stroke:var(--ink-2);fill:none;stroke-width:1.5}.tdt-app .canvas-panel{flex:1;height:100vh;display:flex;flex-direction:column;position:relative}.tdt-app .toolbar{display:flex;align-items:center;justify-content:space-between;padding:var(--s-3) var(--s-5);background:var(--paper);border-bottom:1px solid var(--line);gap:var(--s-2);flex-wrap:wrap}.tdt-app .toolbar-group{display:flex;gap:var(--s-2);align-items:center}.tdt-app .tool-btn{height:36px;padding:0 var(--s-3);border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .15s var(--ease-spring);gap:4px;font-size:var(--fs-xs);font-weight:var(--fw-medium);font-family:var(--font-sans)}.tdt-app .tool-btn:hover{background:var(--wash);color:var(--ink)}.tdt-app .tool-btn.active{background:var(--accent);border-color:var(--accent);color:#fff}.tdt-app .tool-btn svg{width:16px;height:16px}.tdt-app .btn-primary{padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);background:var(--accent);color:#fff;border:none;font-size:var(--fs-sm);font-weight:var(--fw-semi);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-primary:hover{background:var(--accent2)}.tdt-app .swatches-area{flex:1;display:flex;gap:0;overflow:hidden;padding:var(--s-3) var(--s-3) 0;min-height:0}.tdt-app .swatch-card{flex:1;min-width:0;min-height:200px;border-radius:var(--r) var(--r) 0 0;position:relative;cursor:pointer;transition:all .3s var(--ease-spring);display:flex;flex-direction:column;justify-content:flex-end;padding:var(--s-3);overflow:hidden}.tdt-app .swatch-card:hover .swatch-actions{opacity:1;transform:translateY(0)}.tdt-app .swatch-actions{position:absolute;top:var(--s-3);right:var(--s-3);display:flex;flex-direction:column;gap:var(--s-2);opacity:0;transform:translateY(-8px);transition:.2s var(--ease-spring)}.tdt-app .swatch-action-btn{width:30px;height:30px;border-radius:var(--r-sm);background:rgba(0,0,0,.5);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,.15);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:var(--fs-sm);transition:.15s var(--ease-spring)}.tdt-app .swatch-action-btn:hover{background:rgba(0,0,0,.7)}.tdt-app .swatch-action-btn.locked{background:var(--accent);border-color:var(--accent)}.tdt-app .swatch-name{font-size:var(--fs-2xs);opacity:.7;margin-bottom:2px;font-weight:var(--fw-medium);text-shadow:0 1px 2px rgba(0,0,0,.4);text-transform:capitalize}.tdt-app .swatch-hex{font-size:var(--fs-base);font-weight:var(--fw-bold);font-family:var(--font-mono);text-shadow:0 1px 3px rgba(0,0,0,.4);letter-spacing:var(--ls-body)}.tdt-app .swatch-rgb{font-size:var(--fs-2xs);opacity:.7;font-family:var(--font-mono);margin-top:2px;text-shadow:0 1px 2px rgba(0,0,0,.4)}.tdt-app .drag-handle{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;opacity:0;transition:.15s var(--ease-spring);cursor:grab;font-size:var(--fs-xs)}.tdt-app .swatch-card:hover .drag-handle{opacity:1}.tdt-app .bottom-bar{display:flex;align-items:center;gap:var(--s-3);padding:var(--s-3) var(--s-5);background:var(--paper);border-top:1px solid var(--line);flex-wrap:wrap}.tdt-app .mini-preview{display:flex;gap:3px;height:32px;flex-shrink:0}.tdt-app .mini-swatch{width:24px;height:100%;border-radius:var(--r-sm);cursor:pointer;transition:.15s var(--ease-spring);border:1px solid var(--line)}.tdt-app .mini-swatch:hover{transform:scaleY(1.15)}.tdt-app .palette-name{flex:1;min-width:120px;padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);background:var(--wash);border:1px solid var(--line);color:var(--ink);font-size:var(--fs-sm);font-family:var(--font-sans)}.tdt-app .palette-name::placeholder{color:var(--faint)}.tdt-app .btn-outline{padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--ink-2);font-size:var(--fs-sm);font-weight:var(--fw-medium);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-outline:hover{background:var(--wash);color:var(--ink)}.tdt-app .primary-tab{padding:var(--s-5)}.tdt-app .color-input-group{margin-bottom:var(--s-5)}.tdt-app .color-input-group label{display:block;font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi)}.tdt-app .hex-input-wrap{display:flex;gap:var(--s-2);align-items:center}.tdt-app .hex-input{flex:1;padding:var(--s-3);border-radius:var(--r-sm);background:var(--wash);border:1px solid var(--line);color:var(--ink);font-family:var(--font-mono);font-size:var(--fs-base);outline:none;transition:border-color .15s var(--ease-spring)}.tdt-app .hex-input:focus{border-color:var(--accent)}.tdt-app .color-preview-box{width:40px;height:40px;border-radius:var(--r-sm);border:2px solid var(--line);cursor:pointer;overflow:hidden}.tdt-app .color-preview-box input[type=color]{width:50px;height:50px;border:none;cursor:pointer;margin:-5px}.tdt-app .slider-group{margin-bottom:var(--s-4)}.tdt-app .slider-group label{display:flex;justify-content:space-between;font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:6px;font-weight:var(--fw-semi)}.tdt-app .slider-group input[type=range]{width:100%;-webkit-appearance:none;height:6px;border-radius:3px;background:var(--line);outline:none}.tdt-app .slider-group input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:16px;height:16px;border-radius:50%;background:var(--accent);cursor:pointer;border:2px solid var(--paper)}.tdt-app .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}.tdt-app .modal-overlay.show{display:flex}.tdt-app .modal{background:var(--paper);border-radius:var(--r-lg);padding:var(--s-7);max-width:560px;width:90%;max-height:85vh;overflow-y:auto;position:relative}.tdt-app .modal h2{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-5);letter-spacing:var(--ls-heading)}.tdt-app .modal-close{position:absolute;top:var(--s-4);right:var(--s-4);width:32px;height:32px;border-radius:var(--r-sm);background:var(--wash);border:none;color:var(--ink-2);cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring)}.tdt-app .modal-close:hover{background:var(--line)}.tdt-app .wcag-grid{display:grid;gap:var(--s-3)}.tdt-app .wcag-pair{display:flex;align-items:center;gap:var(--s-3);padding:var(--s-3);border-radius:var(--r-sm);background:var(--wash)}.tdt-app .wcag-preview{width:100px;height:40px;border-radius:var(--r-sm);display:flex;align-items:center;justify-content:center;font-size:var(--fs-sm);font-weight:var(--fw-bold);font-family:var(--font-mono)}.tdt-app .wcag-info{flex:1;font-size:var(--fs-sm);color:var(--sub)}.tdt-app .wcag-ratio{font-weight:var(--fw-bold);color:var(--ink)}.tdt-app .wcag-badge{display:inline-block;padding:2px 8px;border-radius:var(--r-sm);font-size:var(--fs-2xs);font-weight:var(--fw-semi);margin-left:var(--s-2)}.tdt-app .wcag-pass{background:#dcfce7;color:#166534}.tdt-app .wcag-fail{background:#fee2e2;color:#991b1b}.tdt-app .gradient-tab{padding:var(--s-5)}.tdt-app .gradient-preview{width:100%;height:80px;border-radius:var(--r);margin-bottom:var(--s-5);border:1px solid var(--line)}.tdt-app .gradient-type-row{display:flex;gap:var(--s-2);margin-bottom:var(--s-3)}.tdt-app .grad-type-btn{padding:6px var(--s-3);border-radius:var(--r-sm);background:var(--wash);border:1px solid var(--line);color:var(--ink-2);font-size:var(--fs-xs);font-weight:var(--fw-medium);cursor:pointer;transition:.15s var(--ease-spring);font-family:var(--font-sans)}.tdt-app .grad-type-btn.active{background:var(--accent);border-color:var(--accent);color:#fff}.tdt-app .angle-control{display:flex;align-items:center;gap:var(--s-3);margin-bottom:var(--s-3)}.tdt-app .angle-dial{width:48px;height:48px;border-radius:50%;background:conic-gradient(from 0deg,var(--line),var(--line-2),var(--line),var(--line-2),var(--line));border:2px solid var(--line);cursor:pointer;position:relative}.tdt-app .angle-dial::after{content:'';position:absolute;top:50%;left:50%;width:2px;height:22px;background:var(--ink);transform-origin:bottom center;transform:translate(-50%,-100%) rotate(var(--angle,0deg));border-radius:1px}.tdt-app .gradient-output{background:var(--wash);border-radius:var(--r-sm);padding:var(--s-4);font-family:var(--font-mono);font-size:var(--fs-xs);color:var(--sub);word-break:break-all;position:relative;border:1px solid var(--line)}.tdt-app .gradient-output .copy-btn{position:absolute;top:var(--s-2);right:var(--s-2);padding:4px 10px;border-radius:var(--r-sm);background:var(--line);border:none;color:var(--ink-2);font-size:var(--fs-2xs);cursor:pointer;font-weight:var(--fw-semi);font-family:var(--font-sans)}.tdt-app .gradient-output .copy-btn:hover{background:var(--accent);color:#fff}.tdt-app .variations-panel{padding:var(--s-3) var(--s-5);border-top:1px solid var(--line);display:none}.tdt-app .variations-panel.show{display:block}.tdt-app .variations-title{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi)}.tdt-app .variations-row{display:flex;gap:4px;height:40px;border-radius:var(--r-sm);overflow:hidden}.tdt-app .variations-row div{flex:1;cursor:pointer;transition:.15s var(--ease-spring);position:relative}.tdt-app .variations-row div:hover{transform:scaleY(1.1)}.tdt-app .variations-row div::after{content:attr(data-hex);position:absolute;bottom:4px;left:50%;transform:translateX(-50%);font-size:9px;font-family:var(--font-mono);color:rgba(255,255,255,.8);text-shadow:0 1px 2px rgba(0,0,0,.5);white-space:nowrap;opacity:0;transition:.15s var(--ease-spring)}.tdt-app .variations-row div:hover::after{opacity:1}.tdt-app .copy-menu{position:fixed;background:var(--paper);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-1);box-shadow:0 8px 24px rgba(0,0,0,.12);z-index:200;min-width:180px;display:none}.tdt-app .copy-menu.show{display:block}.tdt-app .copy-menu-item{padding:var(--s-2) var(--s-3);font-size:var(--fs-xs);font-family:var(--font-mono);cursor:pointer;border-radius:var(--r-sm);transition:.1s var(--ease-spring);display:flex;justify-content:space-between;align-items:center}.tdt-app .copy-menu-item:hover{background:var(--wash)}.tdt-app .copy-menu-item .label{color:var(--faint);font-family:var(--font-sans);font-size:var(--fs-2xs);text-transform:uppercase;letter-spacing:var(--ls-caps)}.tdt-app .cb-sim-row{display:flex;gap:var(--s-2);margin-top:var(--s-3);flex-wrap:wrap}.tdt-app .cb-chip{padding:4px 10px;border-radius:var(--r);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);font-family:var(--font-sans);color:var(--ink-2)}.tdt-app .cb-chip:hover{border-color:var(--faint)}.tdt-app .cb-chip.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .matrix-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}.tdt-app .matrix-overlay.show{display:flex}.tdt-app .matrix-modal{background:var(--paper);border-radius:var(--r-lg);padding:var(--s-7);max-width:600px;width:90%;max-height:85vh;overflow:auto;position:relative}.tdt-app .matrix-grid{display:grid;gap:2px;margin-top:var(--s-4)}.tdt-app .matrix-cell{width:100%;aspect-ratio:1;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:var(--fw-bold);font-family:var(--font-mono)}.tdt-app .matrix-header{font-size:var(--fs-2xs);color:var(--faint);text-align:center;padding:4px;font-weight:var(--fw-semi)}.tdt-app .history-section{padding:var(--s-3) var(--s-5);border-top:1px solid var(--line)}.tdt-app .history-title{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi);display:flex;justify-content:space-between;align-items:center}.tdt-app .history-clear{font-size:var(--fs-2xs);color:var(--faint);cursor:pointer;border:none;background:none;font-family:var(--font-sans)}.tdt-app .history-clear:hover{color:var(--ink)}.tdt-app .history-row{display:flex;gap:4px;height:28px;border-radius:var(--r-sm);overflow:hidden;cursor:pointer;margin-bottom:var(--s-2);border:1px solid transparent;transition:.15s var(--ease-spring)}.tdt-app .history-row:hover{border-color:var(--accent)}.tdt-app .history-row div{flex:1}.tdt-app .toast{position:fixed;bottom:var(--s-6);left:50%;transform:translateX(-50%) translateY(100px);background:var(--ink);color:var(--paper);padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-sm);z-index:200;transition:all .3s var(--ease-spring);pointer-events:none}.tdt-app .toast.show{transform:translateX(-50%) translateY(0)}
@media(max-width:900px){.tdt-app{flex-direction:column;overflow:auto}.tdt-app .sidebar{width:100%;min-width:auto;height:auto;border-right:none;border-bottom:1px solid var(--line)}.tdt-app .canvas-panel{height:auto;min-height:60vh}.tdt-app .swatches-area{flex-wrap:wrap;min-height:300px}.tdt-app .swatch-card{min-width:calc(50% - 6px);min-height:180px}
}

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

/* These were authored as full-viewport apps: html/body carried height:100%
   and overflow:hidden, and inner panels used 100vh. Inside a page that has a
   header, footer and its own scroll, that has to become a bounded box.

   A fixed height (not min-height) is deliberate: it reserves the space before
   the JS runs, so the tool cannot push the footer down as it initialises.
   That is the difference between a good and a bad CLS score here.

   `position:relative; z-index:0` is the important line. The site header is
   sticky at z-index 200; these tools ship modals at 100 and toasts at 200, so
   a tool modal opened UNDER the header and a toast tied with it. Making
   .tdt-app its own stacking context makes every z-index inside it local, so
   the tool can never fight the site chrome again. `contain:layout paint` also
   makes this the containing block for the tools' position:fixed overlays, so
   they land inside the app rather than over the whole viewport — which is what
   you want from a tool embedded in a page. */
.tdt-app{
  position:relative;
  z-index:0;
  height:clamp(620px, 86vh, 1040px);
  overflow:hidden;
  border:1px solid var(--glass-border);
  border-radius:var(--r-xl);
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  box-shadow:var(--glass-shadow), inset 0 1px 0 var(--glass-hi);
  contain:layout paint;
}

/* Break the app out of the prose column. These are workspaces, not
   paragraphs — Adobe's colour wheel is the hero of its page and this should
   be too. Clamped so it never exceeds the site's --max grid. */
.tdt-app{
  width:min(100vw - (2 * var(--gutter)), var(--max));
  max-width:none;
  margin-inline:auto;
  margin-block:var(--s-6);
}
.single .entry-content > .tdt-app,
.page .entry-content > .tdt-app{ max-width:none; }

.tdt-app .canvas-panel,
.tdt-app .preview-panel,
.tdt-app .controls,
.tdt-app .sidebar{ height:100%; max-height:100%; min-height:0; }

/* The wheel was a fixed 280px on every screen — small enough that picking a
   hue is fiddly, and far from the hero element it is in Adobe's colour wheel.
   It is an <svg> with a viewBox, so scaling the wrapper scales the drawing
   cleanly with no JS change. */
.tdt-app .wheel-wrap{
  width:clamp(280px, 46vmin, 520px) !important;
  height:clamp(280px, 46vmin, 520px) !important;
}
.tdt-app .wheel-wrap > svg,
.tdt-app #colorWheel{ width:100%; height:100%; display:block; }

/* Harmony tiles: Adobe shows these as generously sized diagram tiles, and at
   40px ours were cramped enough that the diagrams were hard to read. */
.tdt-app .harmony-btn{
  width:52px; height:52px;
  border-radius:var(--r);
}
.tdt-app .harmony-row{ gap:var(--s-3); }

/* Tool chrome picks up the site's glass treatment so it reads as part of the
   site rather than an embedded iframe. Deliberately limited to a handful of
   chrome surfaces — never repeated across list items, per the performance
   rule that keeps backdrop-filter off the 473-card grid. */
.tdt-app .sidebar,
.tdt-app .controls,
.tdt-app .controls-card,
.tdt-app .toolbar{
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  border-color:var(--glass-border);
}
.tdt-app .swatch-card{ border-radius:var(--r-lg); }

@media(max-width:900px){
  /* Stacked, and tall enough that the wheel and the swatches are both usable
     without the panels collapsing into slivers. */
  .tdt-app{
    height:auto;
    min-height:auto;
    overflow:visible;
    width:auto;
    margin-inline:0;
    border-radius:var(--r-lg);
  }
  .tdt-app .canvas-panel,
  .tdt-app .preview-panel,
  .tdt-app .controls,
  .tdt-app .sidebar{ height:auto; max-height:none; }
  .tdt-app .color-wheel,
  .tdt-app .wheel,
  .tdt-app #colorWheel{
    width:min(78vw, 340px) !important;
    height:min(78vw, 340px) !important;
  }
  /* Touch targets. 44px is the accessibility floor and several of these
     shipped at 28-32px. */
  .tdt-app button,
  .tdt-app .tab,
  .tdt-app .tiny-btn{ min-height:44px; }
}
TDT_PALETTE_GENERATOR_CSS
,
			'html' => <<<'TDT_PALETTE_GENERATOR_HTML'
<aside class="sidebar">
  
  <div class="tabs">
    <div class="tab" data-tab="primary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2"/></svg> Primary</div>
    <div class="tab active" data-tab="wheel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/></svg> Wheel</div>
    <div class="tab" data-tab="gradient"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/></svg> Gradient</div>
  </div>
  <div class="tab-content primary-tab" id="tab-primary" style="display:none">
    <div class="color-input-group">
      <label>Hex Color</label>
      <div class="hex-input-wrap"><input type="text" class="hex-input" id="hexInput" value="#6c5ce7" maxlength="7" spellcheck="false"><div class="color-preview-box"><input type="color" id="colorPicker" value="#6c5ce7"></div></div>
    </div>
    <div class="slider-group"><label><span>Hue</span><span id="hueVal">262</span>&deg;</label><input type="range" id="hueSlider" min="0" max="360" value="262"></div>
    <div class="slider-group"><label><span>Saturation</span><span id="satVal">75</span>%</label><input type="range" id="satSlider" min="0" max="100" value="75"></div>
    <div class="slider-group"><label><span>Lightness</span><span id="lightVal">64</span>%</label><input type="range" id="lightSlider" min="0" max="100" value="64"></div>
    <div style="margin-top:var(--s-4)"><label style="display:block;font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi)">Color Blindness Simulation</label>
      <div class="cb-sim-row">
        <button class="cb-chip active" data-cb="none">Normal</button>
        <button class="cb-chip" data-cb="protanopia">Protanopia</button>
        <button class="cb-chip" data-cb="deuteranopia">Deuteranopia</button>
        <button class="cb-chip" data-cb="tritanopia">Tritanopia</button>
        <button class="cb-chip" data-cb="achromatopsia">Mono</button>
      </div>
    </div>
  </div>
  <div class="tab-content wheel-section" id="tab-wheel"><div class="wheel-wrap"><svg id="colorWheel" viewBox="0 0 280 280"></svg></div></div>
  <div class="tab-content gradient-tab" id="tab-gradient" style="display:none">
    <div class="gradient-preview" id="gradientPreview"></div>
    <div class="gradient-type-row"><button class="grad-type-btn active" data-type="linear">Linear</button><button class="grad-type-btn" data-type="radial">Radial</button><button class="grad-type-btn" data-type="conic">Conic</button></div>
    <div class="angle-control"><div class="angle-dial" id="angleDial"></div><div style="flex:1"><div class="slider-group" style="margin:0"><label><span>Angle</span><span id="angleVal">90</span>&deg;</label><input type="range" id="angleSlider" min="0" max="360" value="90"></div></div></div>
    <div class="gradient-output" id="gradientOutput"><button class="copy-btn" onclick="copyGradient()">Copy</button><code id="gradientCSS">linear-gradient(90deg, #6c5ce7, #00cec9)</code></div>
    <div style="margin-top:var(--s-3)"><button class="btn-outline" onclick="copyTailwind()" style="width:100%;justify-content:center">Copy Tailwind Classes</button></div>
  </div>
  <div class="harmony-section">
    <div class="harmony-label">Color harmonies: <span id="harmonyName">Compound</span></div>
    <div class="harmony-row">
      <button class="harmony-btn" data-harmony="analogous" title="Analogous"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0110 10M12 2a10 10 0 00-10 10M12 2v20"/><circle cx="12" cy="6" r="2.5" fill="currentColor" stroke="none"/></svg></button>
      <button class="harmony-btn" data-harmony="monochromatic" title="Monochromatic"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="2" x2="12" y2="22"/></svg></button>
      <button class="harmony-btn" data-harmony="triadic" title="Triadic"><svg viewBox="0 0 24 24"><polygon points="12,2 22,20 2,20"/></svg></button>
      <button class="harmony-btn" data-harmony="tetradic" title="Tetradic"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="1"/></svg></button>
      <button class="harmony-btn" data-harmony="complementary" title="Complementary"><svg viewBox="0 0 24 24"><line x1="4" y1="12" x2="20" y2="12"/><circle cx="6" cy="12" r="2.5" fill="currentColor" stroke="none"/><circle cx="18" cy="12" r="2.5" fill="currentColor" stroke="none"/></svg></button>
      <button class="harmony-btn active" data-harmony="compound" title="Compound"><svg viewBox="0 0 24 24"><path d="M4 12h16M12 4v16"/><circle cx="12" cy="4" r="2" fill="currentColor" stroke="none"/><circle cx="20" cy="12" r="2" fill="currentColor" stroke="none"/><circle cx="12" cy="20" r="2" fill="currentColor" stroke="none"/><circle cx="4" cy="12" r="2" fill="currentColor" stroke="none"/></svg></button>
      <button class="harmony-btn" data-harmony="split" title="Split"><svg viewBox="0 0 24 24"><line x1="12" y1="2" x2="4" y2="22"/><line x1="12" y1="2" x2="20" y2="22"/><line x1="4" y1="22" x2="20" y2="22"/></svg></button>
    </div>
  </div>
  <div class="variations-panel" id="variationsPanel"><div class="variations-title">Shades & Tints</div><div class="variations-row" id="variationsRow"></div></div>
  <div class="history-section"><div class="history-title">Recent Palettes <button class="history-clear" onclick="clearHistory()">Clear</button></div><div id="historyList"></div></div>
</aside>
<main class="canvas-panel">
  <div class="toolbar">
    <div class="toolbar-group">
      <button class="tool-btn" id="undoBtn" title="Undo (Ctrl+Z)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10h10a5 5 0 015 5v0a5 5 0 01-5 5H3"/><path d="M3 10l4-4M3 10l4 4"/></svg></button>
      <button class="tool-btn" id="redoBtn" title="Redo (Ctrl+Y)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10H11a5 5 0 00-5 5v0a5 5 0 005 5h10"/><path d="M21 10l-4-4M21 10l-4 4"/></svg></button>
      <button class="tool-btn" id="wcagBtn" title="Accessibility Check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg> WCAG</button>
      <button class="tool-btn" id="matrixBtn" title="Contrast Matrix"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg> Matrix</button>
      <button class="tool-btn" id="fullscreenBtn" title="Fullscreen"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/></svg></button>
    </div>
    <button class="btn-primary" id="randomBtn"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 18h1.4c1.3 0 2.5-.6 3.3-1.7l6.1-8.6c.7-1.1 2-1.7 3.3-1.7H22M18 2l4 4-4 4M2 6h1.9c1.5 0 2.9.9 3.6 2.2M22 18l-4 4-4-4h4.3c1.3 0 2.5-.6 3.3-1.7"/></svg> Random</button>
  </div>
  <div class="swatches-area" id="swatchesArea"></div>
  <div class="bottom-bar">
    <div class="mini-preview" id="miniPreview"></div>
    <button class="btn-outline" onclick="showExportModal()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg> Export</button>
    <input type="text" class="palette-name" id="paletteName" placeholder="Palette name">
    <button class="btn-primary" id="createBtn">Save</button>
  </div>
</main>
<div class="modal-overlay" id="wcagModal"><div class="modal" style="position:relative"><button class="modal-close" onclick="closeModals()">&times;</button><h2>Accessibility Contrast Check</h2><div class="wcag-grid" id="wcagGrid"></div></div></div>
<div class="matrix-overlay" id="matrixModal"><div class="matrix-modal"><button class="modal-close" onclick="closeModals()">&times;</button><h2>Contrast Matrix</h2><p style="font-size:var(--fs-sm);color:var(--sub);margin-bottom:var(--s-4)">Contrast ratios between all palette colors. AA requires 4.5:1 for text, 3:1 for large text.</p><div id="matrixContent"></div></div></div>
<div class="modal-overlay" id="exportModal"><div class="modal" style="position:relative"><button class="modal-close" onclick="closeModals()">&times;</button><h2>Export Palette</h2><div id="exportContent"></div></div></div>
<div class="copy-menu" id="copyMenu"></div>
<canvas id="exportCanvas" style="display:none"></canvas>
<div class="toast" id="toast"></div>
TDT_PALETTE_GENERATOR_HTML
,
			'js' => <<<'TDT_PALETTE_GENERATOR_JS'
function tdtCopy(text){
  function legacy(){
    try{
      var ta=document.createElement('textarea');
      ta.value=text;
      ta.setAttribute('readonly','');
      ta.style.cssText='position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var ok=document.execCommand('copy');
      document.body.removeChild(ta);
      return ok;
    }catch(e){ return false; }
  }
  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text)
      .then(function(){ return true; })
      .catch(function(){ return legacy(); });
  }
  return Promise.resolve(legacy());
}

/* A detached <a download> click is unreliable in Chrome and a no-op in
   Firefox. The element has to be in the document. */
function tdtDownload(href, filename){
  var a=document.createElement('a');
  a.href=href;
  a.download=filename;
  a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){
    if (a.parentNode) { a.parentNode.removeChild(a); }
  }, 0);
}


const html=document.documentElement;

const ColorMath={hexToRgb(h){h=h.replace('#','');if(h.length===3)h=h[0]+h[0]+h[1]+h[1]+h[2]+h[2];const n=parseInt(h,16);return{r:(n>>16)&255,g:(n>>8)&255,b:n&255}},rgbToHex(r,g,b){return'#'+[r,g,b].map(x=>Math.round(x).toString(16).padStart(2,'0')).join('')},rgbToHsl(r,g,b){r/=255;g/=255;b/=255;const max=Math.max(r,g,b),min=Math.min(r,g,b);let h,s,l=(max+min)/2;if(max===min){h=s=0}else{const d=max-min;s=l>.5?d/(2-max-min):d/(max+min);switch(max){case r:h=((g-b)/d+(g<b?6:0))/6;break;case g:h=((b-r)/d+2)/6;break;case b:h=((r-g)/d+4)/6;break}}return{h:Math.round(h*360),s:Math.round(s*100),l:Math.round(l*100)}},hslToRgb(h,s,l){h/=360;s/=100;l/=100;let r,g,b;if(s===0){r=g=b=l}else{const q=l<.5?l*(1+s):l+s-l*s,p=2*l-q;const hue=(p,q,t)=>{if(t<0)t++;if(t>1)t--;if(t<1/6)return p+(q-p)*6*t;if(t<.5)return q;if(t<2/3)return p+(q-p)*(2/3-t)*6;return p};r=hue(p,q,h+1/3);g=hue(p,q,h);b=hue(p,q,h-1/3)}return{r:Math.round(r*255),g:Math.round(g*255),b:Math.round(b*255)}},hslToHex(h,s,l){const{r,g,b}=this.hslToRgb(h,s,l);return this.rgbToHex(r,g,b)},hexToHsl(hex){const{r,g,b}=this.hexToRgb(hex);return this.rgbToHsl(r,g,b)},luminance(r,g,b){const a=[r,g,b].map(v=>{v/=255;return v<=.03928?v/12.92:Math.pow((v+.055)/1.055,2.4)});return.2126*a[0]+.7152*a[1]+.0722*a[2]},contrastRatio(h1,h2){const c1=this.hexToRgb(h1),c2=this.hexToRgb(h2);const l1=this.luminance(c1.r,c1.g,c1.b),l2=this.luminance(c2.r,c2.g,c2.b);return(Math.max(l1,l2)+.05)/(Math.min(l1,l2)+.05)},getContrastColor(hex){const{r,g,b}=this.hexToRgb(hex);return this.luminance(r,g,b)>.179?'#000000':'#ffffff'},generateShades(hex,count=9){const{h,s,l}=this.hexToHsl(hex);const shades=[];for(let i=0;i<count;i++){shades.push(this.hslToHex(h,s,Math.max(0,Math.min(100,95-(i*(90/(count-1)))))))}return shades},randomHex(){return'#'+Math.floor(Math.random()*16777215).toString(16).padStart(6,'0')}};

/* Color name lookup (basic) */
const COLOR_NAMES={'#FF0000':'Red','#FF4500':'Orange Red','#FF6347':'Tomato','#FF7F50':'Coral','#FFA500':'Orange','#FFD700':'Gold','#FFFF00':'Yellow','#ADFF2F':'Green Yellow','#7FFF00':'Chartreuse','#00FF00':'Lime','#00FA9A':'Medium Spring','#00CED1':'Dark Turquoise','#00BFFF':'Deep Sky Blue','#0000FF':'Blue','#4B0082':'Indigo','#8B00FF':'Dark Violet','#FF00FF':'Fuchsia','#FF1493':'Deep Pink','#DC143C':'Crimson','#B22222':'Firebrick','#8B4513':'Saddle Brown','#D2691E':'Chocolate','#DAA520':'Goldenrod','#228B22':'Forest Green','#2E8B57':'Sea Green','#20B2AA':'Light Sea Green','#4682B4':'Steel Blue','#6A5ACD':'Slate Blue','#9370DB':'Medium Purple','#BA55D3':'Medium Orchid','#C71585':'Medium Violet Red'};
function getColorName(hex){const h=hex.toUpperCase();if(COLOR_NAMES[h])return COLOR_NAMES[h];const{r,g,b}=ColorMath.hexToRgb(h);const{h:hu,s,l}=ColorMath.rgbToHsl(r,g,b);if(s<10){if(l<15)return'Black';if(l>85)return'White';return'Gray'}if(hu<15)return'Red';if(hu<45)return'Orange';if(hu<70)return'Yellow';if(hu<160)return'Green';if(hu<200)return'Cyan';if(hu<260)return'Blue';if(hu<310)return'Purple';if(hu<345)return'Pink';return'Red'}

/* Color blindness simulation matrices */
const CB_MATRICES={none:[[1,0,0],[0,1,0],[0,0,1]],protanopia:[[.567,.433,0],[.558,.442,0],[0,.242,.758]],deuteranopia:[[.625,.375,0],[.7,.3,0],[0,.3,.7]],tritanopia:[[.95,.05,0],[0,.433,.567],[0,.475,.525]],achromatopsia:[[.299,.587,.114],[.299,.587,.114],[.299,.587,.114]]};
function simulateCB(hex,type){const m=CB_MATRICES[type]||CB_MATRICES.none;const{r,g,b}=ColorMath.hexToRgb(hex);return ColorMath.rgbToHex(Math.round(m[0][0]*r+m[0][1]*g+m[0][2]*b),Math.round(m[1][0]*r+m[1][1]*g+m[1][2]*b),Math.round(m[2][0]*r+m[2][1]*g+m[2][2]*b))}

const HarmonyEngine={getPositions(type,h){switch(type){case'analogous':return[h,(h+30)%360,(h-30+360)%360,(h+60)%360,(h-60+360)%360];case'monochromatic':return[h,h,h,h,h];case'triadic':return[h,(h+120)%360,(h+240)%360,(h+60)%360,(h+180)%360];case'tetradic':return[h,(h+90)%360,(h+180)%360,(h+270)%360,(h+45)%360];case'complementary':return[h,(h+180)%360,(h+15)%360,(h+195)%360,(h+345)%360];case'compound':return[h,(h+150)%360,(h+210)%360,(h+30)%360,(h+330)%360];case'split':return[h,(h+150)%360,(h+210)%360,(h+60)%360,(h+300)%360];default:return[h,(h+72)%360,(h+144)%360,(h+216)%360,(h+288)%360]}},generatePalette(type,hue,sat,light){return this.getPositions(type,hue).map((h,i)=>{const s=type==='monochromatic'?Math.max(10,sat-15+i*7):sat;const l=type==='monochromatic'?Math.max(15,Math.min(90,light-20+i*10)):light;return ColorMath.hslToHex(h,s,l)})}};

const state={palette:[],locked:new Set(),harmony:'compound',baseHue:262,baseSat:75,baseLight:64,undoStack:[],redoStack:[],gradientType:'linear',gradientAngle:90,gradientStops:[],draggingSwatch:null,cbMode:'none',history:JSON.parse(localStorage.getItem('paletteHistory')||'[]')};
function saveState(){state.undoStack.push(JSON.parse(JSON.stringify(state.palette)));if(state.undoStack.length>50)state.undoStack.shift();state.redoStack=[]}
function undo(){if(!state.undoStack.length)return;state.redoStack.push(JSON.parse(JSON.stringify(state.palette)));state.palette=state.undoStack.pop();renderSwatches()}
function redo(){if(!state.redoStack.length)return;state.undoStack.push(JSON.parse(JSON.stringify(state.palette)));state.palette=state.redoStack.pop();renderSwatches()}
function generatePalette(){saveState();const colors=HarmonyEngine.generatePalette(state.harmony,state.baseHue,state.baseSat,state.baseLight);state.palette=colors.map((c,i)=>({hex:c,locked:state.locked.has(i)}));state.gradientStops=colors.slice(0,2);renderSwatches();renderVariations();updateGradient();drawColorWheel();addToHistory()}
function updateFromBase(){saveState();const colors=HarmonyEngine.generatePalette(state.harmony,state.baseHue,state.baseSat,state.baseLight);state.palette=colors.map((c,i)=>({hex:state.palette[i]&&state.palette[i].locked?state.palette[i].hex:c,locked:state.palette[i]?state.palette[i].locked:false}));renderSwatches();renderVariations();updateGradient();drawColorWheel()}

function renderSwatches(){const area=document.getElementById('swatchesArea');area.innerHTML=state.palette.map((swatch,i)=>{const displayHex=state.cbMode!=='none'?simulateCB(swatch.hex,state.cbMode):swatch.hex;const c=ColorMath.getContrastColor(displayHex);const rgb=ColorMath.hexToRgb(swatch.hex);const name=getColorName(swatch.hex);return`<div class="swatch-card" style="background:${displayHex};color:${c}" draggable="true" data-index="${i}" ondragstart="onDragStart(event,${i})" ondragover="onDragOver(event)" ondrop="onDrop(event,${i})" oncontextmenu="showCopyMenu(event,'${swatch.hex}')"><div class="swatch-actions"><button class="swatch-action-btn ${swatch.locked?'locked':''}" onclick="toggleLock(${i})" title="Lock">${swatch.locked?'&#128274;':'&#128275;'}</button><button class="swatch-action-btn" onclick="showVariations(${i})" title="Shades"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M2 12h20"/></svg></button><button class="swatch-action-btn" onclick="removeSwatch(${i})" title="Remove"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg></button></div><div class="drag-handle" style="color:${c}">&#8942;&#8942;</div><span class="swatch-name">${name}</span><span class="swatch-hex">${swatch.hex.toUpperCase()}</span><span class="swatch-rgb">RGB ${rgb.r}, ${rgb.g}, ${rgb.b}</span></div>`}).join('');renderMiniPreview()}

function renderMiniPreview(){document.getElementById('miniPreview').innerHTML=state.palette.map(s=>`<div class="mini-swatch" style="background:${s.hex}" onclick="copyToClipboard('${s.hex.toUpperCase()}')"></div>`).join('')}
function toggleLock(i){state.palette[i].locked=!state.palette[i].locked;if(state.palette[i].locked)state.locked.add(i);else state.locked.delete(i);renderSwatches()}
function removeSwatch(i){if(state.palette.length<=2)return;saveState();state.palette.splice(i,1);renderSwatches();renderVariations()}
function onDragStart(e,i){state.draggingSwatch=i;e.dataTransfer.effectAllowed='move'}
function onDragOver(e){e.preventDefault();e.dataTransfer.dropEffect='move'}
function onDrop(e,i){e.preventDefault();const from=state.draggingSwatch;if(from===null||from===i)return;saveState();const item=state.palette.splice(from,1)[0];state.palette.splice(i,0,item);renderSwatches();state.draggingSwatch=null}
let currentVariationIndex=0;
function showVariations(i){currentVariationIndex=i;document.getElementById('variationsPanel').classList.toggle('show');renderVariations()}
function renderVariations(){const panel=document.getElementById('variationsPanel');if(!panel.classList.contains('show'))return;const hex=state.palette[currentVariationIndex]?.hex||state.palette[0]?.hex;if(!hex)return;const shades=ColorMath.generateShades(hex,9);document.getElementById('variationsRow').innerHTML=shades.map(s=>{const c=ColorMath.getContrastColor(s);return`<div style="background:${s};color:${c}" data-hex="${s.toUpperCase()}" onclick="copyToClipboard('${s.toUpperCase()}')"></div>`}).join('')}

/* Copy context menu */
function showCopyMenu(e,hex){e.preventDefault();e.stopPropagation();const menu=document.getElementById('copyMenu');const rgb=ColorMath.hexToRgb(hex);const{h,s,l}=ColorMath.hexToHsl(hex);menu.innerHTML=`<div class="copy-menu-item" onclick="copyAndClose('${hex.toUpperCase()}')"><span class="label">HEX</span>${hex.toUpperCase()}</div><div class="copy-menu-item" onclick="copyAndClose('rgb(${rgb.r}, ${rgb.g}, ${rgb.b})')"><span class="label">RGB</span>rgb(${rgb.r}, ${rgb.g}, ${rgb.b})</div><div class="copy-menu-item" onclick="copyAndClose('hsl(${h}, ${s}%, ${l}%)')"><span class="label">HSL</span>hsl(${h}, ${s}%, ${l}%)</div><div class="copy-menu-item" onclick="copyAndClose('--color: ${hex};')"><span class="label">CSS Var</span>--color: ${hex};</div><div class="copy-menu-item" onclick="copyAndClose('${hex.toUpperCase()}')"><span class="label">Name</span>${getColorName(hex)}</div>`;menu.style.left=Math.min(e.clientX,window.innerWidth-200)+'px';menu.style.top=Math.min(e.clientY,window.innerHeight-180)+'px';menu.classList.add('show')}
function copyAndClose(text){copyToClipboard(text);document.getElementById('copyMenu').classList.remove('show')}
document.addEventListener('click',()=>document.getElementById('copyMenu').classList.remove('show'));

/* Color blindness chips */
document.querySelectorAll('.cb-chip').forEach(chip=>{chip.addEventListener('click',()=>{document.querySelectorAll('.cb-chip').forEach(c=>c.classList.remove('active'));chip.classList.add('active');state.cbMode=chip.dataset.cb;renderSwatches()})});

/* Contrast Matrix */
document.getElementById('matrixBtn').addEventListener('click',()=>{const colors=state.palette;const n=colors.length;let html='<div class="matrix-grid" style="grid-template-columns:60px repeat('+n+',1fr)"><div></div>';colors.forEach(s=>{html+=`<div class="matrix-header" style="width:100%;aspect-ratio:1;background:${s.hex};border-radius:4px"></div>`});colors.forEach((row,ri)=>{html+=`<div class="matrix-header" style="display:flex;align-items:center;font-size:9px">${row.hex.toUpperCase().slice(0,7)}</div>`;colors.forEach((col,ci)=>{const ratio=ri===ci?'—':ColorMath.contrastRatio(row.hex,col.hex).toFixed(1);const pass=ri===ci?'':parseFloat(ratio)>=4.5;html+=`<div class="matrix-cell" style="background:${ri===ci?'var(--wash)':pass?'#dcfce7':'#fee2e2'};color:${ri===ci?'var(--faint)':pass?'#166534':'#991b1b'}">${ratio}${ratio!=='—'?':1':''}</div>`})});html+='</div>';document.getElementById('matrixContent').innerHTML=html;document.getElementById('matrixModal').classList.add('show')});

/* WCAG Modal */
document.getElementById('wcagBtn').addEventListener('click',()=>{const grid=document.getElementById('wcagGrid');const pairs=[];state.palette.forEach(s=>{[{fg:'#ffffff',bg:s.hex},{fg:'#000000',bg:s.hex}].forEach(p=>{const r=ColorMath.contrastRatio(p.fg,p.bg);pairs.push({...p,ratio:r,aa:r>=4.5,aaa:r>=7})})});for(let i=0;i<state.palette.length-1;i++){const r=ColorMath.contrastRatio(state.palette[i].hex,state.palette[i+1].hex);pairs.push({bg:state.palette[i].hex,fg:state.palette[i+1].hex,ratio:r,aa:r>=4.5,aaa:r>=7})}grid.innerHTML=pairs.map(p=>`<div class="wcag-pair"><div class="wcag-preview" style="background:${p.bg};color:${p.fg}">Aa</div><div class="wcag-info"><div class="wcag-ratio">${p.ratio.toFixed(2)}:1<span class="wcag-badge ${p.aa?'wcag-pass':'wcag-fail'}">AA ${p.aa?'PASS':'FAIL'}</span><span class="wcag-badge ${p.aaa?'wcag-pass':'wcag-fail'}">AAA ${p.aaa?'PASS':'FAIL'}</span></div><div style="font-size:var(--fs-2xs);margin-top:2px;font-family:var(--font-mono)">${p.bg.toUpperCase()} on ${p.fg.toUpperCase()}</div></div></div>`).join('');document.getElementById('wcagModal').classList.add('show')});

/* Export Modal */
function showExportModal(){const css=state.palette.map((s,i)=>`  --color-${i+1}: ${s.hex};`).join('\n');const json=JSON.stringify({name:document.getElementById('paletteName').value||'Untitled',colors:state.palette.map(s=>({hex:s.hex,rgb:ColorMath.hexToRgb(s.hex),hsl:ColorMath.hexToHsl(s.hex),name:getColorName(s.hex)}))},null,2);const tailwind=state.palette.map((s,i)=>`'${i+1}': '${s.hex}'`).join(',\n');document.getElementById('exportContent').innerHTML=`<div style="display:flex;flex-direction:column;gap:var(--s-4)"><div><label style="font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi);display:block;margin-bottom:var(--s-2)">CSS Variables</label><div style="background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-3);font-family:var(--font-mono);font-size:var(--fs-xs);max-height:120px;overflow:auto;cursor:pointer" onclick="copyToClipboard(':root {\\n${css.replace(/'/g,"\\'")}\\n}')">:root {<br>${css.replace(/</g,'&lt;')}<br>}</div></div><div><label style="font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi);display:block;margin-bottom:var(--s-2)">Tailwind Config</label><div style="background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-3);font-family:var(--font-mono);font-size:var(--fs-xs);max-height:120px;overflow:auto;cursor:pointer" onclick="copyToClipboard('colors: {\\n${tailwind.replace(/'/g,"\\'")}\\n}')">${tailwind}</div></div><div><label style="font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi);display:block;margin-bottom:var(--s-2)">JSON</label><div style="background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-3);font-family:var(--font-mono);font-size:var(--fs-xs);max-height:120px;overflow:auto;cursor:pointer" onclick="copyToClipboard(\`${json.replace(/`/g,"\\`")}\`)">${json.slice(0,200)}...</div></div><button class="btn-primary" style="width:100%;justify-content:center" onclick="exportPNG()">Download PNG</button></div>`;document.getElementById('exportModal').classList.add('show')}
function closeModals(){document.querySelectorAll('.modal-overlay,.matrix-overlay').forEach(m=>m.classList.remove('show'))}

/* Palette History */
function addToHistory(){const key=state.palette.map(s=>s.hex).join(',');if(state.history.length>0&&state.history[0].key===key)return;state.history.unshift({key,colors:state.palette.map(s=>s.hex),name:document.getElementById('paletteName').value||''});if(state.history.length>12)state.history.pop();localStorage.setItem('paletteHistory',JSON.stringify(state.history));renderHistory()}
function renderHistory(){document.getElementById('historyList').innerHTML=state.history.slice(0,8).map((h,i)=>`<div class="history-row" onclick="loadHistory(${i})">${h.colors.map(c=>`<div style="background:${c}"></div>`).join('')}</div>`).join('')}
function loadHistory(i){const h=state.history[i];if(!h)return;saveState();state.palette=h.colors.map(c=>({hex:c,locked:false}));if(h.name)document.getElementById('paletteName').value=h.name;renderSwatches();const first=ColorMath.hexToHsl(h.colors[0]);state.baseHue=first.h;state.baseSat=first.s;state.baseLight=first.l;updateSliders();drawColorWheel();renderVariations()}
function clearHistory(){state.history=[];localStorage.removeItem('paletteHistory');renderHistory()}
function updateSliders(){document.getElementById('hueSlider').value=state.baseHue;document.getElementById('satSlider').value=state.baseSat;document.getElementById('lightSlider').value=state.baseLight;document.getElementById('hueVal').textContent=state.baseHue;document.getElementById('satVal').textContent=state.baseSat;document.getElementById('lightVal').textContent=state.baseLight;const hex=ColorMath.hslToHex(state.baseHue,state.baseSat,state.baseLight);document.getElementById('hexInput').value=hex;document.getElementById('colorPicker').value=hex}

/* Color Wheel */
function drawColorWheel(){const svg=document.getElementById('colorWheel');const cx=140,cy=140,r=120;let html='';for(let a=0;a<360;a+=1){const rad1=(a-.5)*Math.PI/180,rad2=(a+.5)*Math.PI/180;html+=`<path d="M${cx},${cy} L${cx+r*Math.cos(rad1)},${cy+r*Math.sin(rad1)} A${r},${r} 0 0,1 ${cx+r*Math.cos(rad2)},${cy+r*Math.sin(rad2)} Z" fill="${ColorMath.hslToHex(a,100,50)}"/>`}html+=`<defs><radialGradient id="w"><stop offset="0%" stop-color="white" stop-opacity=".9"/><stop offset="70%" stop-color="white" stop-opacity="0"/></radialGradient></defs><circle cx="${cx}" cy="${cy}" r="${r}" fill="url(#w)"/><circle cx="${cx}" cy="${cy}" r="30" fill="var(--paper)" stroke="var(--line)" stroke-width="1"/>`;const positions=HarmonyEngine.getPositions(state.harmony,state.baseHue);positions.forEach((h,i)=>{const rad=h*Math.PI/180;const nR=i===0?r*.85:r*.75;const nx=cx+nR*Math.cos(rad),ny=cy+nR*Math.sin(rad);const color=ColorMath.hslToHex(h,state.baseSat,state.baseLight);html+=`<line x1="${cx}" y1="${cy}" x2="${nx}" y2="${ny}" stroke="rgba(128,128,128,.3)" stroke-width="1"/><circle cx="${nx}" cy="${ny}" r="${i===0?14:10}" fill="${color}" stroke="var(--paper)" stroke-width="2" class="wheel-node" data-hue="${h}" style="cursor:pointer"/>`;if(i===0)html+=`<circle cx="${nx}" cy="${ny}" r="18" fill="none" stroke="var(--paper)" stroke-width="1" opacity=".5"/>`});svg.innerHTML=html;svg.querySelectorAll('.wheel-node').forEach(n=>{n.addEventListener('mousedown',startWheelDrag);n.addEventListener('touchstart',startWheelDrag,{passive:false})})}
let wheelDragging=false;
function startWheelDrag(e){e.preventDefault();wheelDragging=true;document.addEventListener('mousemove',onWheelDrag);document.addEventListener('mouseup',stopWheelDrag);document.addEventListener('touchmove',onWheelDrag,{passive:false});document.addEventListener('touchend',stopWheelDrag)}
function onWheelDrag(e){if(!wheelDragging)return;e.preventDefault();const svg=document.getElementById('colorWheel');const rect=svg.getBoundingClientRect();const cx=e.touches?e.touches[0].clientX:e.clientX,cy=e.touches?e.touches[0].clientY:e.clientY;let angle=Math.atan2(cy-rect.top-rect.height/2,cx-rect.left-rect.width/2)*180/Math.PI;if(angle<0)angle+=360;state.baseHue=Math.round(angle);updateSliders();updateFromBase()}
function stopWheelDrag(){wheelDragging=false;document.removeEventListener('mousemove',onWheelDrag);document.removeEventListener('mouseup',stopWheelDrag);document.removeEventListener('touchmove',onWheelDrag);document.removeEventListener('touchend',stopWheelDrag)}
document.getElementById('colorWheel').addEventListener('click',e=>{if(e.target.classList.contains('wheel-node'))return;const rect=e.currentTarget.getBoundingClientRect();let angle=Math.atan2(e.clientY-rect.top-rect.height/2,e.clientX-rect.left-rect.width/2)*180/Math.PI;if(angle<0)angle+=360;state.baseHue=Math.round(angle);updateSliders();updateFromBase()});

/* Gradient */
document.querySelectorAll('.grad-type-btn').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('.grad-type-btn').forEach(x=>x.classList.remove('active'));b.classList.add('active');state.gradientType=b.dataset.type;updateGradient()}));
document.getElementById('angleSlider').addEventListener('input',e=>{state.gradientAngle=parseInt(e.target.value);document.getElementById('angleVal').textContent=state.gradientAngle;document.getElementById('angleDial').style.setProperty('--angle',state.gradientAngle+'deg');updateGradient()});
function updateGradient(){const colors=state.palette.slice(0,Math.max(2,state.gradientStops.length));const stops=colors.map((s,i)=>`${s.hex} ${Math.round((i/(colors.length-1))*100)}%`).join(', ');let css;switch(state.gradientType){case'radial':css=`radial-gradient(circle, ${stops})`;break;case'conic':css=`conic-gradient(from ${state.gradientAngle}deg, ${stops})`;break;default:css=`linear-gradient(${state.gradientAngle}deg, ${stops})`}document.getElementById('gradientCSS').textContent=css;document.getElementById('gradientPreview').style.background=css;document.getElementById('angleDial').style.setProperty('--angle',state.gradientAngle+'deg')}
function copyGradient(){copyToClipboard(document.getElementById('gradientCSS').textContent)}
function copyTailwind(){const c=state.palette;if(c.length<2)return;const dirMap={0:'to-r',45:'to-br',90:'to-b',135:'to-bl',180:'to-l',225:'to-tl',270:'to-t',315:'to-tr'};copyToClipboard(`bg-gradient-${dirMap[state.gradientAngle]||'to-r'} ${c.map(s=>`from-[${s.hex}]`).join(' ')} ${c.length>1?`to-[${c[c.length-1].hex}]`:''}`.replace(/\s+/g,' ').trim());showToast('Tailwind classes copied!')}

/* Export PNG */
function exportPNG(){const canvas=document.getElementById('exportCanvas'),c=canvas.getContext('2d');const colors=state.palette,name=document.getElementById('paletteName').value||'My Color Palette';const cols=Math.min(3,colors.length),rows=Math.ceil(colors.length/cols);const blockW=340,blockH=420,labelH=70,gap=24,pad=40,headerH=80;canvas.width=pad*2+cols*blockW+(cols-1)*gap;canvas.height=headerH+rows*(blockH+labelH)+(rows-1)*gap+pad;c.fillStyle='#ffffff';c.fillRect(0,0,canvas.width,canvas.height);c.fillStyle='#171717';c.font='bold 28px Inter,sans-serif';c.fillText(name,pad,pad+32);c.font='14px Inter,sans-serif';c.fillStyle='#71717A';c.fillText(`${colors.length} colors`,pad,pad+56);colors.forEach((swatch,i)=>{const col=i%cols,row=Math.floor(i/cols);const x=pad+col*(blockW+gap),y=headerH+pad+row*(blockH+labelH+gap);c.fillStyle=swatch.hex;c.beginPath();c.roundRect(x,y,blockW,blockH,8);c.fill();c.fillStyle='#171717';c.font='bold 18px ui-monospace,SFMono,monospace';c.fillText(swatch.hex.toUpperCase(),x,y+blockH+28);const rgb=ColorMath.hexToRgb(swatch.hex);c.fillStyle='#71717A';c.font='13px ui-monospace,SFMono,monospace';c.fillText(`RGB ${rgb.r}, ${rgb.g}, ${rgb.b}`,x,y+blockH+50)});tdtDownload(canvas.toDataURL('image/png'), `${name.replace(/\s+/g,'-').toLowerCase()}.png`);showToast('PNG exported!')}

/* Tab/harmony/events */
document.querySelectorAll('.tab').forEach(tab=>{tab.addEventListener('click',()=>{document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));document.querySelectorAll('.tab-content').forEach(c=>c.style.display='none');tab.classList.add('active');document.getElementById('tab-'+tab.dataset.tab).style.display='';if(tab.dataset.tab==='wheel')setTimeout(drawColorWheel,50);if(tab.dataset.tab==='gradient')updateGradient()})});
document.querySelectorAll('.harmony-btn').forEach(btn=>{btn.addEventListener('click',()=>{document.querySelectorAll('.harmony-btn').forEach(b=>b.classList.remove('active'));btn.classList.add('active');state.harmony=btn.dataset.harmony;document.getElementById('harmonyName').textContent=state.harmony.charAt(0).toUpperCase()+state.harmony.slice(1);generatePalette()})});
document.getElementById('hexInput').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;if(/^#[0-9a-fA-F]{6}$/.test(v)){const{h,s,l}=ColorMath.hexToHsl(v);state.baseHue=h;state.baseSat=s;state.baseLight=l;updateSliders();document.getElementById('colorPicker').value=v;updateFromBase()}});
document.getElementById('colorPicker').addEventListener('input',e=>{const{h,s,l}=ColorMath.hexToHsl(e.target.value);state.baseHue=h;state.baseSat=s;state.baseLight=l;updateSliders();updateFromBase()});
['hue','sat','light'].forEach(key=>{document.getElementById(key+'Slider').addEventListener('input',function(){const v=parseInt(this.value);document.getElementById(key+'Val').textContent=v;if(key==='hue')state.baseHue=v;else if(key==='sat')state.baseSat=v;else state.baseLight=v;const hex=ColorMath.hslToHex(state.baseHue,state.baseSat,state.baseLight);document.getElementById('hexInput').value=hex;document.getElementById('colorPicker').value=hex;updateFromBase()})});
document.getElementById('undoBtn').addEventListener('click',undo);
document.getElementById('redoBtn').addEventListener('click',redo);
document.getElementById('randomBtn').addEventListener('click',()=>{state.baseHue=Math.floor(Math.random()*360);state.baseSat=40+Math.floor(Math.random()*50);state.baseLight=35+Math.floor(Math.random()*40);updateSliders();generatePalette()});
document.getElementById('fullscreenBtn').addEventListener('click',()=>{if(!document.fullscreenElement)document.documentElement.requestFullscreen();else document.exitFullscreen()});
document.getElementById('createBtn').addEventListener('click',()=>{addToHistory();showToast('Palette saved!')});
function copyToClipboard(text){tdtCopy(text).then(()=>showToast(`Copied: ${text.substring(0,40)}${text.length>40?'...':''}`))}
function showToast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2000)}
document.addEventListener('keydown',e=>{if(e.target.tagName==='INPUT')return;if(e.key===' '){e.preventDefault();document.getElementById('randomBtn').click()}if((e.metaKey||e.ctrlKey)&&e.key==='z'){e.preventDefault();undo()}if((e.metaKey||e.ctrlKey)&&e.key==='y'){e.preventDefault()}if(e.key==='Escape')closeModals()});
function loadFromURL(){const params=new URLSearchParams(window.location.search);const name=params.get('name');if(name)document.getElementById('paletteName').value=name;const colors=[];for(let i=0;i<10;i++){const c=params.get('c'+i);if(c)colors.push({hex:c,locked:false})}if(colors.length>0){state.palette=colors;renderSwatches();const first=ColorMath.hexToHsl(colors[0].hex);state.baseHue=first.h;state.baseSat=first.s;state.baseLight=first.l;updateSliders();drawColorWheel();updateGradient()}}
generatePalette();loadFromURL();renderHistory();


/* ------------------------------------------------------------------ *
 * Integration enhancements for the palette generator.
 * Appended after the tool's own script, so everything above is defined.
 * ------------------------------------------------------------------ */
(function () {
  var app = document.querySelector('.tdt-app--palette-generator');
  if (!app) { return; }

  /* --- 1. Wheel dragging -------------------------------------------
     The original bound mousedown to each .wheel-node. But every palette
     update calls drawColorWheel(), which does svg.innerHTML = html and
     destroys the very node being dragged — so the drag died the moment
     the palette first updated, and the wheel stopped responding.

     Binding to the <svg> instead fixes it, because the svg element is
     never replaced, only its children. Pointer capture then keeps events
     coming even when the cursor leaves the element. Dragging anywhere on
     the wheel now sets the hue, as it does in Adobe's. */
  var svg = document.getElementById('colorWheel');
  if (svg) {
    /* Neutralise the old per-node binding so the two cannot both run. */
    if (typeof window.startWheelDrag === 'function') {
      window.startWheelDrag = function (e) { if (e && e.preventDefault) { e.preventDefault(); } };
    }

    var dragging = false;

    function hueFromEvent(e) {
      var rect = svg.getBoundingClientRect();
      var px = (e.touches ? e.touches[0].clientX : e.clientX) - rect.left - rect.width / 2;
      var py = (e.touches ? e.touches[0].clientY : e.clientY) - rect.top - rect.height / 2;
      var angle = Math.atan2(py, px) * 180 / Math.PI;
      if (angle < 0) { angle += 360; }
      return Math.round(angle);
    }

    function apply(e) {
      state.baseHue = hueFromEvent(e);
      if (typeof updateSliders === 'function') { updateSliders(); }
      if (typeof updateFromBase === 'function') { updateFromBase(); }
    }

    svg.style.touchAction = 'none';   /* stop the page scrolling under a drag */

    svg.addEventListener('pointerdown', function (e) {
      dragging = true;
      try { svg.setPointerCapture(e.pointerId); } catch (err) {}
      e.preventDefault();
      apply(e);
    });

    svg.addEventListener('pointermove', function (e) {
      if (!dragging) { return; }
      e.preventDefault();
      apply(e);
    });

    ['pointerup', 'pointercancel'].forEach(function (evt) {
      svg.addEventListener(evt, function (e) {
        dragging = false;
        try { svg.releasePointerCapture(e.pointerId); } catch (err) {}
      });
    });
  }

  /* --- 2. Click a swatch to copy its hex ---------------------------
     Right-click already opened a format menu, but left-click — the
     obvious gesture — did nothing. Ignores clicks on the swatch's own
     buttons so lock and delete still work. */
  var area = document.getElementById('swatchesArea');
  if (area) {
    area.addEventListener('click', function (e) {
      if (e.target.closest('button, .swatch-action-btn, a')) { return; }
      var card = e.target.closest('.swatch-card');
      if (!card) { return; }
      var i = parseInt(card.getAttribute('data-index'), 10);
      var sw = state.palette[i];
      if (!sw) { return; }
      var hex = sw.hex.toUpperCase();
      tdtCopy(hex).then(function (ok) {
        if (typeof showToast === 'function') {
          showToast(ok ? 'Copied ' + hex : 'Press Ctrl/Cmd+C to copy ' + hex);
        }
      });
    });
    area.style.cursor = 'pointer';
    area.setAttribute('title', 'Click a colour to copy its hex');
  }

  /* --- 3. Download the palette as a PNG -----------------------------
     exportPNG() existed but was buried behind the export modal. This puts
     it on the toolbar next to Random, where it is actually findable. */
  var toolbar = document.querySelector('.tdt-app--palette-generator .toolbar')
             || document.querySelector('.tdt-app--palette-generator .canvas-toolbar');
  var randomBtn = document.getElementById('randomBtn');
  if (randomBtn && typeof exportPNG === 'function' && !document.getElementById('tdtPngBtn')) {
    var btn = document.createElement('button');
    btn.id = 'tdtPngBtn';
    btn.type = 'button';
    btn.className = randomBtn.className.replace(/\bactive\b/, '');
    btn.textContent = 'Download PNG';
    btn.setAttribute('aria-label', 'Download this palette as a PNG image');
    btn.addEventListener('click', function () {
      try {
        exportPNG();
      } catch (err) {
        if (typeof showToast === 'function') { showToast('Could not export PNG'); }
      }
    });
    randomBtn.parentNode.insertBefore(btn, randomBtn);
  }
})();
TDT_PALETTE_GENERATOR_JS
,
		),
		'contrast-checker' => array(
			'title' => 'Color Contrast Checker',
			'h1'    => 'Colour contrast checker',
			'desc'  => 'Check any colour pair against WCAG AA and AAA, for normal and large text. Live ratio, pass/fail badges and suggested fixes. Free, no signup.',
			'lede'  => 'Enter a foreground and background colour to get the exact contrast ratio and whether it clears WCAG AA and AAA. Everything runs in your browser.',
			'css' => <<<'TDT_CONTRAST_CHECKER_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{box-sizing:border-box;margin:0;padding:0}.tdt-app, .tdt-app{height:100%;font-family:var(--font-sans);background:var(--canvas);color:var(--ink);overflow:hidden}.tdt-app{display:flex}.tdt-app .controls{width:480px;min-width:480px;height:100vh;background:var(--paper);display:flex;flex-direction:column;border-right:1px solid var(--line);overflow-y:auto;padding:var(--s-8) var(--s-7)}.tdt-app .controls::-webkit-scrollbar{width:5px}.tdt-app .controls::-webkit-scrollbar-thumb{background:var(--line);border-radius:3px}.tdt-app .page-title{font-family:var(--font-display);font-size:var(--fs-3xl);font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-3)}.tdt-app .page-desc{font-size:var(--fs-base);color:var(--sub);line-height:var(--lh-body);margin-bottom:var(--s-7)}.tdt-app .ratio-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--s-6);flex-wrap:wrap;gap:var(--s-2)}.tdt-app .ratio-label{font-size:var(--fs-sm);color:var(--sub);text-decoration:underline;text-decoration-style:dotted;text-underline-offset:3px}.tdt-app .ratio-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:var(--r);font-size:var(--fs-sm);font-weight:var(--fw-bold);margin-left:var(--s-2)}.tdt-app .ratio-badge.pass{background:#dcfce7;color:#166534}.tdt-app .ratio-badge.warn{background:#fef3c7;color:#92400e}.tdt-app .ratio-badge.fail{background:#fee2e2;color:#991b1b}.tdt-app .compare-link{font-size:var(--fs-sm);color:var(--accent);cursor:pointer;font-weight:var(--fw-semi)}.tdt-app .color-inputs{display:flex;gap:var(--s-4);align-items:flex-start;margin-bottom:var(--s-5)}.tdt-app .color-field{flex:1}.tdt-app .color-field-label{font-size:var(--fs-xs);color:var(--sub);margin-bottom:var(--s-2);font-weight:var(--fw-medium)}.tdt-app .color-input-wrap{display:flex;align-items:center;gap:var(--s-2);padding:var(--s-3);border:1.5px solid var(--line);border-radius:var(--r-sm);background:var(--paper);transition:.2s var(--ease-spring)}.tdt-app .color-input-wrap:focus-within{border-color:var(--accent);box-shadow:0 0 0 3px rgba(36,84,255,.1)}.tdt-app .color-dot{width:32px;height:32px;border-radius:50%;border:2px solid var(--line);flex-shrink:0;cursor:pointer;position:relative;overflow:hidden}.tdt-app .color-dot input[type=color]{position:absolute;inset:-8px;width:calc(100% + 16px);height:calc(100% + 16px);border:none;cursor:pointer}.tdt-app .color-hex-input{flex:1;border:none;outline:none;font-size:var(--fs-base);font-family:var(--font-sans);font-weight:var(--fw-bold);color:var(--ink);background:transparent}.tdt-app .swap-btn{width:36px;height:36px;border-radius:50%;background:var(--wash);border:1.5px solid var(--line);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s var(--ease-spring);flex-shrink:0;margin-top:var(--s-6)}.tdt-app .swap-btn:hover{background:var(--line);transform:rotate(180deg)}.tdt-app .swap-btn svg{width:16px;height:16px;stroke:var(--ink-2)}.tdt-app .slider-row{display:flex;gap:var(--s-4);margin-bottom:var(--s-5)}.tdt-app .slider-col{flex:1}.tdt-app .slider-track{position:relative;height:40px;border-radius:var(--r-sm);overflow:hidden;cursor:pointer}.tdt-app .slider-track canvas{width:100%;height:100%;display:block}.tdt-app .slider-thumb{position:absolute;top:50%;width:20px;height:20px;border-radius:50%;background:#fff;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.3);transform:translate(-50%,-50%);pointer-events:none;z-index:2}.tdt-app .slider-val{position:absolute;right:8px;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.6);color:#fff;padding:2px 8px;border-radius:var(--r-sm);font-size:var(--fs-2xs);font-weight:var(--fw-bold);z-index:3}.tdt-app .result-tabs{display:flex;gap:0;border-bottom:1.5px solid var(--line);margin-bottom:var(--s-5)}.tdt-app .result-tab{padding:var(--s-3) var(--s-4);font-size:var(--fs-sm);font-weight:var(--fw-semi);color:var(--faint);cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1.5px;transition:.15s var(--ease-spring)}.tdt-app .result-tab:hover{color:var(--ink-2)}.tdt-app .result-tab.active{color:var(--ink);border-bottom-color:var(--ink)}.tdt-app .summary-table{width:100%}.tdt-app .summary-row{display:grid;grid-template-columns:1fr 100px 100px;align-items:center;padding:var(--s-4) 0;border-bottom:1px solid var(--wash)}.tdt-app .summary-row:last-child{border-bottom:none}.tdt-app .summary-row.header{padding:var(--s-2) 0}.tdt-app .summary-row.header span{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi)}.tdt-app .summary-cat{font-size:var(--fs-base);font-weight:var(--fw-semi);color:var(--ink);text-decoration:underline;text-decoration-style:dotted;text-underline-offset:3px;cursor:help}.tdt-app .summary-val{display:flex;align-items:center;justify-content:center;gap:5px;font-size:var(--fs-sm);font-weight:var(--fw-semi)}.tdt-app .summary-val.pass{color:var(--green)}.tdt-app .summary-val.fail{color:var(--red)}.tdt-app .summary-val .icon{width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:10px}.tdt-app .summary-val.pass .icon{background:#dcfce7;color:var(--green)}.tdt-app .summary-val.fail .icon{background:#fee2e2;color:var(--red)}.tdt-app .suggestions-list{display:flex;flex-direction:column;gap:var(--s-3)}.tdt-app .suggestion-item{display:flex;align-items:center;gap:var(--s-3);padding:var(--s-3);border-radius:var(--r-sm);background:var(--wash);cursor:pointer;transition:.15s var(--ease-spring);border:1.5px solid transparent}.tdt-app .suggestion-item:hover{border-color:var(--accent);background:#f0f0ff}.tdt-app .suggestion-preview{width:48px;height:48px;border-radius:var(--r-sm);display:flex;align-items:center;justify-content:center;font-size:var(--fs-base);font-weight:var(--fw-bold);flex-shrink:0}.tdt-app .suggestion-info{flex:1}.tdt-app .suggestion-ratio{font-size:var(--fs-sm);font-weight:var(--fw-bold);color:var(--ink)}.tdt-app .suggestion-desc{font-size:var(--fs-xs);color:var(--faint)}.tdt-app .suggestion-badge{padding:3px 8px;border-radius:var(--r-sm);font-size:var(--fs-2xs);font-weight:var(--fw-semi)}.tdt-app .suggestion-badge.pass{background:#dcfce7;color:#166534}.tdt-app .set-ratio-section{padding:var(--s-2) 0}.tdt-app .set-ratio-section label{display:block;font-size:var(--fs-xs);color:var(--sub);margin-bottom:var(--s-2);font-weight:var(--fw-medium)}.tdt-app .set-ratio-input{display:flex;gap:var(--s-2);align-items:center}.tdt-app .set-ratio-input input{flex:1;padding:var(--s-3) var(--s-4);border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-base);font-weight:var(--fw-bold);font-family:var(--font-sans);outline:none}.tdt-app .set-ratio-input input:focus{border-color:var(--accent)}.tdt-app .set-ratio-input span{font-size:var(--fs-base);color:var(--faint)}.tdt-app .target-row{display:flex;gap:var(--s-2);margin-top:var(--s-3)}.tdt-app .target-chip{padding:6px var(--s-4);border-radius:var(--r);font-size:var(--fs-xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);font-family:var(--font-sans)}.tdt-app .target-chip:hover{border-color:var(--accent)}.tdt-app .target-chip.active{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .preview-panel{flex:1;height:100vh;display:flex;flex-direction:column;padding:var(--s-5) var(--s-6);overflow-y:auto}.tdt-app .preview-label{font-size:var(--fs-2xs);font-weight:var(--fw-semi);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-4)}.tdt-app .browser-mock{flex:1;background:var(--paper);border-radius:var(--r-lg);box-shadow:0 8px 40px rgba(0,0,0,.08);overflow:hidden;display:flex;flex-direction:column;min-height:500px}.tdt-app .browser-bar{display:flex;align-items:center;gap:var(--s-2);padding:var(--s-3) var(--s-4);background:var(--wash);border-bottom:1px solid var(--line)}.tdt-app .browser-dots{display:flex;gap:6px}.tdt-app .browser-dots span{width:10px;height:10px;border-radius:50%}.tdt-app .browser-dots span:first-child{background:#ff5f57}.tdt-app .browser-dots span:nth-child(2){background:#febc2e}.tdt-app .browser-dots span:last-child{background:#28c840}.tdt-app .browser-url{flex:1;padding:6px var(--s-3);border-radius:var(--r-sm);background:var(--paper);font-size:var(--fs-xs);color:var(--faint);border:1px solid var(--line)}.tdt-app .preview-content{flex:1;display:flex;position:relative;overflow:hidden}.tdt-app .preview-left{flex:1;background:#d4c5a9;display:flex;align-items:flex-end;padding:var(--s-6);position:relative;overflow:hidden}.tdt-app .preview-left::before{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 400'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%23b8a88a'/%3E%3Cstop offset='100%25' stop-color='%238b7355'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect fill='url(%23g)' width='400' height='400'/%3E%3Ccircle cx='200' cy='180' r='80' fill='%23a09078' opacity='0.5'/%3E%3Ccircle cx='160' cy='220' r='40' fill='%23c4b496' opacity='0.4'/%3E%3C/svg%3E") center/cover;opacity:.6}.tdt-app .preview-left-text{position:relative;z-index:1;color:#fff;font-size:var(--fs-sm);font-weight:var(--fw-medium);opacity:.8}.tdt-app .preview-right{flex:1;display:flex;flex-direction:column;justify-content:center;padding:var(--s-8) var(--s-7);transition:background-color .3s var(--ease-spring)}.tdt-app .preview-asterisk{font-size:48px;margin-bottom:var(--s-4);transition:color .3s;opacity:.8}.tdt-app .preview-heading{font-family:var(--font-display);font-size:36px;font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-4);transition:color .3s}.tdt-app .preview-desc{font-size:var(--fs-base);line-height:var(--lh-body);margin-bottom:var(--s-7);transition:color .3s;opacity:.85}.tdt-app .preview-btn{display:inline-flex;align-items:center;justify-content:center;padding:var(--s-4) var(--s-7);border-radius:var(--r-sm);font-size:var(--fs-base);font-weight:var(--fw-bold);border:none;cursor:pointer;transition:all .3s var(--ease-spring);width:fit-content;font-family:var(--font-sans)}.tdt-app .newsletter-card{flex:1;display:flex;align-items:center;justify-content:center;padding:var(--s-5)}.tdt-app .newsletter-inner{background:var(--paper);border-radius:var(--r-xl);padding:var(--s-8) var(--s-7);max-width:520px;width:100%;box-shadow:0 4px 24px rgba(0,0,0,.06);transition:all .3s var(--ease-spring)}.tdt-app .newsletter-heading{font-family:var(--font-display);font-size:var(--fs-2xl);font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-3);transition:color .3s}.tdt-app .newsletter-desc{font-size:var(--fs-base);line-height:var(--lh-body);margin-bottom:var(--s-6);transition:color .3s}.tdt-app .newsletter-form{display:flex;gap:var(--s-3);margin-bottom:var(--s-5)}.tdt-app .newsletter-input{flex:1;padding:var(--s-4);border-radius:var(--r-sm);font-size:var(--fs-base);font-family:var(--font-sans);outline:none;transition:all .3s var(--ease-spring);border:1.5px solid var(--line)}.tdt-app .newsletter-submit{padding:var(--s-4) var(--s-6);border-radius:var(--r-sm);font-size:var(--fs-base);font-weight:var(--fw-bold);border:none;cursor:pointer;transition:all .3s var(--ease-spring);font-family:var(--font-sans)}.tdt-app .newsletter-footer{font-size:var(--fs-xs);text-align:center;transition:color .3s}.tdt-app .newsletter-footer a{transition:color .3s}.tdt-app .preview-modes{display:flex;gap:var(--s-2);margin-bottom:var(--s-4);flex-wrap:wrap}.tdt-app .preview-mode-btn{padding:6px var(--s-4);border-radius:var(--r-sm);font-size:var(--fs-xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--sub);font-family:var(--font-sans)}.tdt-app .preview-mode-btn:hover{border-color:var(--faint)}.tdt-app .preview-mode-btn.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .cb-preview-row{display:flex;gap:var(--s-2);margin-bottom:var(--s-4);flex-wrap:wrap}.tdt-app .cb-preview-chip{padding:4px 10px;border-radius:var(--r);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);font-family:var(--font-sans);color:var(--ink-2)}.tdt-app .cb-preview-chip:hover{border-color:var(--faint)}.tdt-app .cb-preview-chip.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .custom-text-input{width:100%;padding:var(--s-3);border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-base);font-family:var(--font-sans);outline:none;margin-bottom:var(--s-3);color:var(--ink);background:var(--paper)}.tdt-app .custom-text-input:focus{border-color:var(--accent)}.tdt-app .text-size-slider{display:flex;align-items:center;gap:var(--s-3);margin-bottom:var(--s-4)}.tdt-app .text-size-slider label{font-size:var(--fs-xs);color:var(--sub);font-weight:var(--fw-medium);white-space:nowrap}.tdt-app .text-size-slider input[type=range]{flex:1;-webkit-appearance:none;height:6px;border-radius:3px;background:var(--line);outline:none}.tdt-app .text-size-slider input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:16px;height:16px;border-radius:50%;background:var(--accent);cursor:pointer;border:2px solid var(--paper)}.tdt-app .text-size-slider span{font-size:var(--fs-xs);color:var(--faint);font-family:var(--font-mono);min-width:40px}.tdt-app .component-previews{display:flex;flex-direction:column;gap:var(--s-3);margin-top:var(--s-4)}.tdt-app .comp-preview{padding:var(--s-4);border-radius:var(--r-sm);border:1px solid var(--line)}.tdt-app .comp-preview-label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi);margin-bottom:var(--s-2)}.tdt-app .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}.tdt-app .modal-overlay.show{display:flex}.tdt-app .modal{background:var(--paper);border-radius:var(--r-lg);padding:var(--s-7);max-width:560px;width:90%;max-height:85vh;overflow-y:auto;position:relative}.tdt-app .modal h2{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-5);letter-spacing:var(--ls-heading)}.tdt-app .modal-close{position:absolute;top:var(--s-4);right:var(--s-4);width:32px;height:32px;border-radius:var(--r-sm);background:var(--wash);border:none;color:var(--ink-2);cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center}.tdt-app .modal-close:hover{background:var(--line)}.tdt-app .export-section{margin-top:var(--s-5);padding:var(--s-4);background:var(--wash);border-radius:var(--r-sm);border:1px solid var(--line)}.tdt-app .export-section h3{font-size:var(--fs-sm);font-weight:var(--fw-bold);margin-bottom:var(--s-3)}.tdt-app .toast{position:fixed;bottom:var(--s-6);left:50%;transform:translateX(-50%) translateY(80px);background:var(--ink);color:var(--paper);padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-sm);z-index:200;transition:.3s var(--ease-spring);pointer-events:none}.tdt-app .toast.show{transform:translateX(-50%) translateY(0)}
@media(max-width:1000px){.tdt-app{flex-direction:column;overflow:auto}.tdt-app .controls{width:100%;min-width:auto;height:auto;border-right:none;border-bottom:1px solid var(--line);padding:var(--s-6) var(--s-5)}.tdt-app .preview-panel{height:auto;min-height:60vh;padding:var(--s-5)}.tdt-app .color-inputs{flex-direction:column}.tdt-app .swap-btn{margin:0 auto;transform:rotate(90deg)}.tdt-app .slider-row{flex-direction:column}}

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

/* These were authored as full-viewport apps: html/body carried height:100%
   and overflow:hidden, and inner panels used 100vh. Inside a page that has a
   header, footer and its own scroll, that has to become a bounded box.

   A fixed height (not min-height) is deliberate: it reserves the space before
   the JS runs, so the tool cannot push the footer down as it initialises.
   That is the difference between a good and a bad CLS score here.

   `position:relative; z-index:0` is the important line. The site header is
   sticky at z-index 200; these tools ship modals at 100 and toasts at 200, so
   a tool modal opened UNDER the header and a toast tied with it. Making
   .tdt-app its own stacking context makes every z-index inside it local, so
   the tool can never fight the site chrome again. `contain:layout paint` also
   makes this the containing block for the tools' position:fixed overlays, so
   they land inside the app rather than over the whole viewport — which is what
   you want from a tool embedded in a page. */
.tdt-app{
  position:relative;
  z-index:0;
  height:clamp(620px, 86vh, 1040px);
  overflow:hidden;
  border:1px solid var(--glass-border);
  border-radius:var(--r-xl);
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  box-shadow:var(--glass-shadow), inset 0 1px 0 var(--glass-hi);
  contain:layout paint;
}

/* Break the app out of the prose column. These are workspaces, not
   paragraphs — Adobe's colour wheel is the hero of its page and this should
   be too. Clamped so it never exceeds the site's --max grid. */
.tdt-app{
  width:min(100vw - (2 * var(--gutter)), var(--max));
  max-width:none;
  margin-inline:auto;
  margin-block:var(--s-6);
}
.single .entry-content > .tdt-app,
.page .entry-content > .tdt-app{ max-width:none; }

.tdt-app .canvas-panel,
.tdt-app .preview-panel,
.tdt-app .controls,
.tdt-app .sidebar{ height:100%; max-height:100%; min-height:0; }

/* The wheel was a fixed 280px on every screen — small enough that picking a
   hue is fiddly, and far from the hero element it is in Adobe's colour wheel.
   It is an <svg> with a viewBox, so scaling the wrapper scales the drawing
   cleanly with no JS change. */
.tdt-app .wheel-wrap{
  width:clamp(280px, 46vmin, 520px) !important;
  height:clamp(280px, 46vmin, 520px) !important;
}
.tdt-app .wheel-wrap > svg,
.tdt-app #colorWheel{ width:100%; height:100%; display:block; }

/* Harmony tiles: Adobe shows these as generously sized diagram tiles, and at
   40px ours were cramped enough that the diagrams were hard to read. */
.tdt-app .harmony-btn{
  width:52px; height:52px;
  border-radius:var(--r);
}
.tdt-app .harmony-row{ gap:var(--s-3); }

/* Tool chrome picks up the site's glass treatment so it reads as part of the
   site rather than an embedded iframe. Deliberately limited to a handful of
   chrome surfaces — never repeated across list items, per the performance
   rule that keeps backdrop-filter off the 473-card grid. */
.tdt-app .sidebar,
.tdt-app .controls,
.tdt-app .controls-card,
.tdt-app .toolbar{
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  border-color:var(--glass-border);
}
.tdt-app .swatch-card{ border-radius:var(--r-lg); }

@media(max-width:900px){
  /* Stacked, and tall enough that the wheel and the swatches are both usable
     without the panels collapsing into slivers. */
  .tdt-app{
    height:auto;
    min-height:auto;
    overflow:visible;
    width:auto;
    margin-inline:0;
    border-radius:var(--r-lg);
  }
  .tdt-app .canvas-panel,
  .tdt-app .preview-panel,
  .tdt-app .controls,
  .tdt-app .sidebar{ height:auto; max-height:none; }
  .tdt-app .color-wheel,
  .tdt-app .wheel,
  .tdt-app #colorWheel{
    width:min(78vw, 340px) !important;
    height:min(78vw, 340px) !important;
  }
  /* Touch targets. 44px is the accessibility floor and several of these
     shipped at 28-32px. */
  .tdt-app button,
  .tdt-app .tab,
  .tdt-app .tiny-btn{ min-height:44px; }
}

/* ---------------------------------------------------------------------
   Contrast checker: design-system alignment and preview layout.
   Appended after the tool's own scoped CSS, so these win on source order.
   --------------------------------------------------------------------- */

/* The tool shipped its own semantic palette — #166534 on #dcfce7 for pass,
   #991b1b for fail, #92400e for warn. This site already has meaning colours
   for exactly this, and they are the measured, AA-checked ones. Reusing them
   means a "pass" badge here is the same green as a "free" badge everywhere
   else, which is the point of having tokens at all. */
.tdt-app .ratio-badge.pass,
.tdt-app .suggestion-badge.pass,
.tdt-app .summary-val.pass .icon{
  background:var(--free-bg) !important;
  color:var(--free) !important;
}
.tdt-app .ratio-badge.warn,
.tdt-app .suggestion-badge.warn{
  background:var(--deal-bg) !important;
  color:var(--deal) !important;
}
.tdt-app .ratio-badge.fail,
.tdt-app .suggestion-badge.fail,
.tdt-app .summary-val.fail .icon{
  background:color-mix(in srgb, var(--red) 12%, transparent) !important;
  color:var(--red) !important;
}
.tdt-app .suggestion-item:hover{ background:var(--header-hover) !important; }

/* The preview panel is the point of this tool, so give it the room. The
   controls rail was a hard 480px, which on a 1280px canvas left the preview
   permanently cramped and, below ~1100px, squeezed to almost nothing. */
.tdt-app .controls{
  width:clamp(340px, 32%, 460px) !important;
  min-width:0 !important;
  padding:var(--s-6) var(--s-6) !important;
}
.tdt-app .preview-panel{
  padding:var(--s-5) !important;
  min-width:0;
}

/* Fill the empty space. The browser mock stretches, and the newsletter card
   inside it was capped at 520px in an 800px area, which left most of the
   preview blank — the opposite of useful when the whole job is judging a
   colour pair at realistic size. */
.tdt-app .browser-mock{
  flex:1 1 auto;
  min-height:0;
  display:flex;
  flex-direction:column;
  border:1px solid var(--line);
  border-radius:var(--r-lg);
  box-shadow:var(--shadow-lg);
}
.tdt-app .preview-content{ flex:1 1 auto; min-height:0; }
.tdt-app .newsletter-card{ padding:var(--s-6); }
.tdt-app .newsletter-inner{
  max-width:640px;
  box-shadow:var(--shadow);
  border:1px solid var(--line);
}

/* The hero preview's left block was a hardcoded beige (#d4c5a9) that belongs
   to no palette on this site. It is a placeholder, so it should read as one:
   a neutral surface from our own tokens with a subtle diagonal hatch. */
.tdt-app .preview-left{
  background:
    repeating-linear-gradient(
      45deg,
      var(--wash) 0 10px,
      var(--canvas) 10px 20px
    ) !important;
  border-right:1px solid var(--line);
}
.tdt-app .preview-left-text{
  color:var(--faint) !important;
  font-size:var(--fs-sm);
  font-weight:var(--fw-medium);
  letter-spacing:var(--ls-caps);
  text-transform:uppercase;
}

/* Below the flex breakpoint the rail and preview stack, so let both breathe
   rather than inheriting desktop proportions. */
@media(max-width:900px){
  .tdt-app .controls{
    width:100% !important;
    max-width:none !important;
    padding:var(--s-5) !important;
  }
  .tdt-app .browser-mock{ min-height:420px; }
  .tdt-app .newsletter-inner{ max-width:none; }
}
TDT_CONTRAST_CHECKER_CSS
,
			'html' => <<<'TDT_CONTRAST_CHECKER_HTML'
<aside class="controls">
  <div class="ratio-header">
    <div><span class="ratio-label">Contrast ratio</span><span class="ratio-badge" id="ratioBadge"><span id="ratioText">4.19 : 1</span></span></div>
    <span class="compare-link" onclick="showExportModal()">Export Report</span>
  </div>
  <div class="color-inputs">
    <div class="color-field"><div class="color-field-label">Foreground color</div><div class="color-input-wrap"><div class="color-dot" id="fgDot" style="background:#82B394"><input type="color" id="fgPicker" value="#82B394"></div><input type="text" class="color-hex-input" id="fgHex" value="#82B394" maxlength="7" spellcheck="false"></div></div>
    <button class="swap-btn" onclick="swapColors()" title="Swap"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 16V4m0 0L3 8m4-4l4 4M17 8v12m0 0l4-4m-4 4l-4-4"/></svg></button>
    <div class="color-field"><div class="color-field-label">Background color</div><div class="color-input-wrap"><div class="color-dot" id="bgDot" style="background:#73008C"><input type="color" id="bgPicker" value="#73008C"></div><input type="text" class="color-hex-input" id="bgHex" value="#73008C" maxlength="7" spellcheck="false"></div></div>
  </div>
  <div class="slider-row">
    <div class="slider-col"><div class="slider-track" id="fgSliderTrack"><canvas id="fgSliderCanvas" height="40"></canvas><div class="slider-thumb" id="fgSliderThumb" style="left:70%"></div><div class="slider-val" id="fgSliderVal">0.7</div></div></div>
    <div class="slider-col"><div class="slider-track" id="bgSliderTrack"><canvas id="bgSliderCanvas" height="40"></canvas><div class="slider-thumb" id="bgSliderThumb" style="left:50%"></div><div class="slider-val" id="bgSliderVal">0.5</div></div></div>
  </div>
  <div class="result-tabs">
    <div class="result-tab active" data-tab="summary">Summary</div>
    <div class="result-tab" data-tab="suggestions">Suggestions</div>
    <div class="result-tab" data-tab="setratio">Set ratio</div>
  </div>
  <div class="tab-panel" id="panel-summary">
    <div class="summary-table">
      <div class="summary-row header"><span>Category</span><span style="text-align:center">AA</span><span style="text-align:center">AAA</span></div>
      <div class="summary-row"><span class="summary-cat" title=">= 18pt or >= 14pt bold">Large text</span><div class="summary-val" id="aaLarge"><span class="icon">&#10003;</span> Pass</div><div class="summary-val" id="aaaLarge"><span class="icon">&#10007;</span> Fail</div></div>
      <div class="summary-row"><span class="summary-cat" title="< 18pt and < 14pt bold">Small text</span><div class="summary-val" id="aaSmall"><span class="icon">&#10007;</span> Fail</div><div class="summary-val" id="aaaSmall"><span class="icon">&#10007;</span> Fail</div></div>
      <div class="summary-row"><span class="summary-cat" title="Icons and UI components">Graphics & UI</span><div class="summary-val" id="aaGraph"><span class="icon">&#10003;</span> Pass</div><div class="summary-val" id="aaaGraph"><span style="font-size:var(--fs-xs);color:var(--faint)">N/A</span></div></div>
    </div>
    <div class="component-previews" id="componentPreviews"></div>
  </div>
  <div class="tab-panel" id="panel-suggestions" style="display:none"><div class="suggestions-list" id="suggestionsList"></div></div>
  <div class="tab-panel" id="panel-setratio" style="display:none">
    <div class="set-ratio-section">
      <label>Target contrast ratio</label>
      <div class="set-ratio-input"><input type="number" id="targetRatio" value="4.5" min="1" max="21" step="0.1"><span>: 1</span></div>
      <div class="target-row"><button class="target-chip" data-ratio="3">3:1</button><button class="target-chip active" data-ratio="4.5">4.5:1</button><button class="target-chip" data-ratio="7">7:1</button></div>
      <div style="margin-top:var(--s-5)"><div class="summary-row"><span class="summary-cat">Meets target?</span><div class="summary-val" id="targetResult" style="grid-column:span 2"><span class="icon">&#10003;</span> Yes</div></div>
      <div style="margin-top:var(--s-3);padding:var(--s-3);border-radius:var(--r-sm);background:var(--wash);font-size:var(--fs-sm);color:var(--sub)" id="targetSuggestion"></div></div>
    </div>
  </div>
</aside>
<main class="preview-panel">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--s-4);flex-wrap:wrap;gap:var(--s-2)">
    <span class="preview-label">Preview</span>
    <div class="preview-modes">
      <button class="preview-mode-btn active" data-mode="newsletter" onclick="setPreviewMode('newsletter')">Newsletter</button>
      <button class="preview-mode-btn" data-mode="hero" onclick="setPreviewMode('hero')">Hero</button>
      <button class="preview-mode-btn" data-mode="card" onclick="setPreviewMode('card')">Card</button>
      <button class="preview-mode-btn" data-mode="custom" onclick="setPreviewMode('custom')">Custom</button>
    </div>
  </div>
  <div style="display:flex;gap:var(--s-3);margin-bottom:var(--s-4);flex-wrap:wrap">
    <div class="cb-preview-row" style="margin:0;flex:1"><button class="cb-preview-chip active" data-cb="none" onclick="setCBPreview('none',this)">Normal</button><button class="cb-preview-chip" data-cb="protanopia" onclick="setCBPreview('protanopia',this)">Protanopia</button><button class="cb-preview-chip" data-cb="deuteranopia" onclick="setCBPreview('deuteranopia',this)">Deuteranopia</button><button class="cb-preview-chip" data-cb="tritanopia" onclick="setCBPreview('tritanopia',this)">Tritanopia</button></div>
    <div class="text-size-slider" style="margin:0;flex:1"><label>Size</label><input type="range" id="textSizeSlider" min="12" max="48" value="16" oninput="updateTextSize(this.value)"><span id="textSizeVal">16px</span></div>
  </div>
  <div class="browser-mock">
    <div class="browser-bar"><div class="browser-dots"><span></span><span></span><span></span></div><div class="browser-url">preview.example.com</div></div>
    <div class="preview-content" id="preview-newsletter"><div class="newsletter-card"><div class="newsletter-inner" id="newsletterCard"><h2 class="newsletter-heading" id="nlHeading">New tools, worth knowing about</h2><p class="newsletter-desc" id="nlDesc">An occasional email when something genuinely good lands — with its drawbacks, not just the pitch.</p><div class="newsletter-form"><input type="text" class="newsletter-input" id="nlInput" placeholder="you@studio.com" readonly><button class="newsletter-submit" id="nlSubmit">Subscribe</button></div><p class="newsletter-footer" id="nlFooter">No spam, unsubscribe in one click. <a href="#" onclick="event.preventDefault()">Privacy</a>.</p></div></div></div>
    <div class="preview-content" id="preview-hero" style="display:none"><div class="preview-left"><span class="preview-left-text">Image placeholder</span></div><div class="preview-right" id="heroRight"><div class="preview-asterisk" id="heroAsterisk">&#10038;</div><h2 class="preview-heading" id="heroHeading">We are Roadie</h2><p class="preview-desc" id="heroDesc">Roadie is full service pottery and ceramics studio offering workshops and classes.</p><button class="preview-btn" id="heroBtn">Shop now</button></div></div>
    <div class="preview-content" id="preview-card" style="display:none;align-items:center;justify-content:center;padding:var(--s-8)"><div style="max-width:380px;width:100%"><div id="cardPreview" style="border-radius:var(--r-lg);padding:var(--s-7)"><div style="font-size:var(--fs-sm);font-weight:var(--fw-bold);margin-bottom:var(--s-2)" id="cardTag">PRODUCT</div><h3 style="font-family:var(--font-display);font-size:var(--fs-xl);font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-3)" id="cardTitle">Design System Kit</h3><p style="font-size:var(--fs-base);line-height:var(--lh-body);margin-bottom:var(--s-5);opacity:.85" id="cardText">A complete toolkit for building accessible, consistent interfaces.</p><button style="padding:var(--s-3) var(--s-6);border-radius:var(--r-sm);font-size:var(--fs-sm);font-weight:var(--fw-bold);border:none;cursor:pointer;font-family:var(--font-sans)" id="cardBtn">Get started</button></div></div></div>
    <div class="preview-content" id="preview-custom" style="display:none;flex-direction:column;padding:var(--s-6);gap:var(--s-4)"><input type="text" class="custom-text-input" id="customTextInput" placeholder="Type your own text here..." oninput="updateCustomPreview()"><div id="customPreviewBox" style="padding:var(--s-6);border-radius:var(--r);text-align:center;transition:all .3s var(--ease-spring)"><span id="customPreviewText" style="font-weight:var(--fw-bold)">The quick brown fox jumps over the lazy dog</span></div></div>
  </div>
</main>
<div class="modal-overlay" id="compareModal"><div class="modal"><button class="modal-close" onclick="closeModals()">&times;</button><h2>Compare Entire Palette</h2><p style="font-size:var(--fs-sm);color:var(--sub);margin-bottom:var(--s-5)">Contrast ratios between all color pairs.</p><div id="compareGrid" style="display:grid;gap:var(--s-2);max-height:400px;overflow-y:auto"></div></div></div>
<div class="modal-overlay" id="exportModal"><div class="modal"><button class="modal-close" onclick="closeModals()">&times;</button><h2>Export Contrast Report</h2><div id="exportContent"></div></div></div>
<div class="toast" id="toast"></div>
TDT_CONTRAST_CHECKER_HTML
,
			'js' => <<<'TDT_CONTRAST_CHECKER_JS'
function tdtCopy(text){
  function legacy(){
    try{
      var ta=document.createElement('textarea');
      ta.value=text;
      ta.setAttribute('readonly','');
      ta.style.cssText='position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var ok=document.execCommand('copy');
      document.body.removeChild(ta);
      return ok;
    }catch(e){ return false; }
  }
  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text)
      .then(function(){ return true; })
      .catch(function(){ return legacy(); });
  }
  return Promise.resolve(legacy());
}

/* A detached <a download> click is unreliable in Chrome and a no-op in
   Firefox. The element has to be in the document. */
function tdtDownload(href, filename){
  var a=document.createElement('a');
  a.href=href;
  a.download=filename;
  a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){
    if (a.parentNode) { a.parentNode.removeChild(a); }
  }, 0);
}


const WCAG={hexToRgb(h){h=h.replace('#','');if(h.length===3)h=h[0]+h[0]+h[1]+h[1]+h[2]+h[2];const n=parseInt(h,16);return[(n>>16)&255,(n>>8)&255,n&255]},rgbToHex(r,g,b){return'#'+[r,g,b].map(x=>Math.max(0,Math.min(255,Math.round(x))).toString(16).padStart(2,'0')).join('')},luminance(r,g,b){const a=[r,g,b].map(v=>{v/=255;return v<=.03928?v/12.92:Math.pow((v+.055)/1.055,2.4)});return.2126*a[0]+.7152*a[1]+.0722*a[2]},contrastRatio(h1,h2){const[r1,g1,b1]=this.hexToRgb(h1),[r2,g2,b2]=this.hexToRgb(h2);const l1=this.luminance(r1,g1,b1),l2=this.luminance(r2,g2,b2);return(Math.max(l1,l2)+.05)/(Math.min(l1,l2)+.05)},getContrastColor(hex){const[r,g,b]=this.hexToRgb(hex);return this.luminance(r,g,b)>.179?'#000000':'#ffffff'},rgbToHsl(r,g,b){r/=255;g/=255;b/=255;const max=Math.max(r,g,b),min=Math.min(r,g,b);let h,s,l=(max+min)/2;if(max===min){h=s=0}else{const d=max-min;s=l>.5?d/(2-max-min):d/(max+min);switch(max){case r:h=((g-b)/d+(g<b?6:0))/6;break;case g:h=((b-r)/d+2)/6;break;case b:h=((r-g)/d+4)/6;break}}return{h:Math.round(h*360),s:Math.round(s*100),l:Math.round(l*100)}},hslToRgb(h,s,l){h/=360;s/=100;l/=100;let r,g,b;if(s===0){r=g=b=l}else{const q=l<.5?l*(1+s):l+s-l*s,p=2*l-q;const hue=(p,q,t)=>{if(t<0)t++;if(t>1)t--;if(t<1/6)return p+(q-p)*6*t;if(t<.5)return q;if(t<2/3)return p+(q-p)*(2/3-t)*6;return p};r=hue(p,q,h+1/3);g=hue(p,q,h);b=hue(p,q,h-1/3)}return[Math.round(r*255),Math.round(g*255),Math.round(b*255)]},suggestColor(base,target,mode){const{h,s,l}=this.rgbToHsl(...this.hexToRgb(base));let best=base;for(let i=0;i<100;i++){const newL=l+(mode==='darken'?-1:1)*i;if(newL<0||newL>100)break;const test=this.rgbToHex(...this.hslToRgb(h,s,newL));if(this.contrastRatio(test,base)>=target){best=test;break}best=test}return best}};
const CB_MATRICES={none:[[1,0,0],[0,1,0],[0,0,1]],protanopia:[[.567,.433,0],[.558,.442,0],[0,.242,.758]],deuteranopia:[[.625,.375,0],[.7,.3,0],[0,.3,.7]],tritanopia:[[.95,.05,0],[0,.433,.567],[0,.475,.525]]};
function simulateCB(hex,type){const m=CB_MATRICES[type]||CB_MATRICES.none;const[r,g,b]=WCAG.hexToRgb(hex);return WCAG.rgbToHex(Math.round(m[0][0]*r+m[0][1]*g+m[0][2]*b),Math.round(m[1][0]*r+m[1][1]*g+m[1][2]*b),Math.round(m[2][0]*r+m[2][1]*g+m[2][2]*b))}

let fgColor='#82B394',bgColor='#73008C',previewMode='newsletter',cbMode='none',textSize=16;
function updateAll(){const ratio=WCAG.contrastRatio(fgColor,bgColor);document.getElementById('ratioText').textContent=ratio.toFixed(2)+' : 1';const badge=document.getElementById('ratioBadge');badge.className='ratio-badge '+(ratio>=7?'pass':ratio>=4.5?'pass':ratio>=3?'warn':'fail');updateSummary('aaLarge',ratio>=3);updateSummary('aaaLarge',ratio>=4.5);updateSummary('aaSmall',ratio>=4.5);updateSummary('aaaSmall',ratio>=7);updateSummary('aaGraph',ratio>=3);updateTarget();generateSuggestions();renderComponentPreviews();document.getElementById('fgDot').style.background=fgColor;document.getElementById('bgDot').style.background=bgColor;document.getElementById('fgPicker').value=fgColor;document.getElementById('bgPicker').value=bgColor;document.getElementById('fgHex').value=fgColor.toUpperCase();document.getElementById('bgHex').value=bgColor.toUpperCase();drawSlider('fg',fgColor);drawSlider('bg',bgColor);updatePreview()}
function updateSummary(id,pass){const el=document.getElementById(id);el.className='summary-val '+(pass?'pass':'fail');el.innerHTML=`<span class="icon">${pass?'&#10003;':'&#10007;'}</span> ${pass?'Pass':'Fail'}`}
function generateSuggestions(){const list=document.getElementById('suggestionsList');const fgHsl=WCAG.rgbToHsl(...WCAG.hexToRgb(fgColor)),bgHsl=WCAG.rgbToHsl(...WCAG.hexToRgb(bgColor));const suggestions=[];for(let step of[-20,-10,10,20]){const l1=Math.max(0,Math.min(100,fgHsl.l+step));const hex1=WCAG.rgbToHex(...WCAG.hslToRgb(fgHsl.h,fgHsl.s,l1));if(WCAG.contrastRatio(hex1,bgColor)>=4.5&&hex1!==fgColor)suggestions.push({fg:hex1,bg:bgColor,ratio:WCAG.contrastRatio(hex1,bgColor),desc:'Foreground adjust'});const l2=Math.max(0,Math.min(100,bgHsl.l+step));const hex2=WCAG.rgbToHex(...WCAG.hslToRgb(bgHsl.h,bgHsl.s,l2));if(WCAG.contrastRatio(fgColor,hex2)>=4.5&&hex2!==bgColor)suggestions.push({fg:fgColor,bg:hex2,ratio:WCAG.contrastRatio(fgColor,hex2),desc:'Background adjust'})}[{fg:'#000000',bg:bgColor,desc:'Black on bg'},{fg:'#ffffff',bg:bgColor,desc:'White on bg'},{fg:fgColor,bg:'#000000',desc:'FG on black'},{fg:fgColor,bg:'#ffffff',desc:'FG on white'}].forEach(r=>{r.ratio=WCAG.contrastRatio(r.fg,r.bg);if(r.ratio>=4.5)suggestions.push(r)});const seen=new Set();const unique=suggestions.filter(s=>{const k=s.fg+s.bg;if(seen.has(k))return false;seen.add(k);return true}).sort((a,b)=>b.ratio-a.ratio).slice(0,6);if(!unique.length){list.innerHTML='<div style="text-align:center;padding:var(--s-6);color:var(--faint);font-size:var(--fs-sm)">Current combination meets AA standards.</div>';return}list.innerHTML=unique.map(s=>`<div class="suggestion-item" onclick="applySuggestion('${s.fg}','${s.bg}')"><div class="suggestion-preview" style="background:${s.bg};color:${s.fg}">Aa</div><div class="suggestion-info"><div class="suggestion-ratio">${s.ratio.toFixed(2)}:1</div><div class="suggestion-desc">${s.desc}</div></div><span class="suggestion-badge pass">AA Pass</span></div>`).join('')}
function applySuggestion(fg,bg){fgColor=fg;bgColor=bg;updateAll();showToast('Colors applied')}
function updateTarget(){const target=parseFloat(document.getElementById('targetRatio').value)||4.5;const ratio=WCAG.contrastRatio(fgColor,bgColor);const pass=ratio>=target;const el=document.getElementById('targetResult');el.className='summary-val '+(pass?'pass':'fail');el.innerHTML=`<span class="icon">${pass?'&#10003;':'&#10007;'}</span> ${pass?'Yes':'No'}`;const sug=document.getElementById('targetSuggestion');if(!pass){const d=WCAG.suggestColor(bgColor,target,'darken'),l=WCAG.suggestColor(bgColor,target,'lighten');sug.innerHTML=`Try: <strong style="cursor:pointer;color:var(--accent)" onclick="bgColor='${d}';updateAll()">${d.toUpperCase()}</strong> or <strong style="cursor:pointer;color:var(--accent)" onclick="bgColor='${l}';updateAll()">${l.toUpperCase()}</strong>`}else sug.innerHTML='Meets the target ratio.'}
function renderComponentPreviews(){const box=document.getElementById('componentPreviews');const c=WCAG.contrastRatio(fgColor,bgColor);box.innerHTML=`<div class="comp-preview"><div class="comp-preview-label">Button Preview</div><div style="display:flex;gap:var(--s-3)"><button style="padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);font-size:var(--fs-sm);font-weight:var(--fw-bold);border:none;background:${bgColor};color:${fgColor};font-family:var(--font-sans)">Primary</button><button style="padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);font-size:var(--fs-sm);font-weight:var(--fw-bold);border:2px solid ${fgColor};background:transparent;color:${fgColor};font-family:var(--font-sans)">Outline</button></div></div><div class="comp-preview"><div class="comp-preview-label">Input Preview</div><input style="width:100%;padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);font-size:var(--fs-sm);border:2px solid ${fgColor};background:${bgColor};color:${fgColor};font-family:var(--font-sans)" value="Input text" readonly></div><div class="comp-preview"><div class="comp-preview-label">Link Preview</div><a style="color:${fgColor};text-decoration:underline;font-size:var(--fs-sm);cursor:pointer">Sample link text (${c.toFixed(1)}:1)</a></div>`}
function drawSlider(type,baseColor){const cv=document.getElementById(type+'SliderCanvas'),ctx=cv.getContext('2d');const rect=cv.parentElement.getBoundingClientRect();cv.width=rect.width*2;cv.height=80;cv.style.width=rect.width+'px';cv.style.height='40px';const{h,s}=WCAG.rgbToHsl(...WCAG.hexToRgb(baseColor));for(let i=0;i<cv.width;i++){const l=100-(i/cv.width)*100;const[r,g,b]=WCAG.hslToRgb(h,s,l);ctx.fillStyle=`rgb(${r},${g},${b})`;ctx.fillRect(i,0,1,cv.height)}const{l}=WCAG.rgbToHsl(...WCAG.hexToRgb(baseColor));document.getElementById(type+'SliderThumb').style.left=(100-l)+'%';document.getElementById(type+'SliderVal').textContent=(l/100).toFixed(2)}
function initSlider(type){const track=document.getElementById(type+'SliderTrack');let dragging=false;function update(e){const rect=track.getBoundingClientRect();const x=Math.max(0,Math.min(1,(e.clientX-rect.left)/rect.width));const l=Math.round((1-x)*100);const base=type==='fg'?fgColor:bgColor;const{h,s}=WCAG.rgbToHsl(...WCAG.hexToRgb(base));if(type==='fg')fgColor=WCAG.rgbToHex(...WCAG.hslToRgb(h,s,l));else bgColor=WCAG.rgbToHex(...WCAG.hslToRgb(h,s,l));updateAll()}track.addEventListener('mousedown',e=>{dragging=true;update(e)});document.addEventListener('mousemove',e=>{if(dragging)update(e)});document.addEventListener('mouseup',()=>dragging=false);track.addEventListener('touchstart',e=>{dragging=true;update(e.touches[0])},{passive:true});document.addEventListener('touchmove',e=>{if(dragging)update(e.touches[0])});document.addEventListener('touchend',()=>dragging=false)}
function updatePreview(){const applyCB=(hex)=>cbMode!=='none'?simulateCB(hex,cbMode):hex;if(previewMode==='newsletter'){document.getElementById('newsletterCard').style.backgroundColor=applyCB(bgColor);document.getElementById('nlHeading').style.color=applyCB(fgColor);document.getElementById('nlHeading').style.fontSize=`clamp(20px,4vw,28px)`;document.getElementById('nlDesc').style.color=applyCB(fgColor);document.getElementById('nlInput').style.color=applyCB(fgColor);document.getElementById('nlInput').style.backgroundColor=WCAG.getContrastColor(bgColor)==='#000'?'rgba(255,255,255,.9)':'rgba(0,0,0,.1)';document.getElementById('nlSubmit').style.backgroundColor=applyCB(fgColor);document.getElementById('nlSubmit').style.color=applyCB(bgColor);document.getElementById('nlFooter').style.color=applyCB(fgColor)}else if(previewMode==='hero'){document.getElementById('heroRight').style.backgroundColor=applyCB(bgColor);document.getElementById('heroAsterisk').style.color=applyCB(fgColor);document.getElementById('heroHeading').style.color=applyCB(fgColor);document.getElementById('heroDesc').style.color=applyCB(fgColor);document.getElementById('heroBtn').style.backgroundColor=applyCB(fgColor);document.getElementById('heroBtn').style.color=applyCB(bgColor)}else if(previewMode==='card'){document.getElementById('cardPreview').style.backgroundColor=applyCB(bgColor);document.getElementById('cardTag').style.color=applyCB(fgColor);document.getElementById('cardTitle').style.color=applyCB(fgColor);document.getElementById('cardText').style.color=applyCB(fgColor);document.getElementById('cardBtn').style.backgroundColor=applyCB(fgColor);document.getElementById('cardBtn').style.color=applyCB(bgColor)}else if(previewMode==='custom'){document.getElementById('customPreviewBox').style.backgroundColor=applyCB(bgColor);document.getElementById('customPreviewText').style.color=applyCB(fgColor);document.getElementById('customPreviewText').style.fontSize=textSize+'px'}}
function setPreviewMode(mode){previewMode=mode;document.querySelectorAll('.preview-mode-btn').forEach(b=>b.classList.remove('active'));document.querySelector(`[data-mode="${mode}"]`).classList.add('active');['newsletter','hero','card','custom'].forEach(m=>{document.getElementById('preview-'+m).style.display=m===mode?(m==='custom'?'flex':'flex'):'none'});updatePreview()}
function setCBPreview(mode,el){cbMode=mode;document.querySelectorAll('.cb-preview-chip').forEach(c=>c.classList.remove('active'));el.classList.add('active');updatePreview()}
function updateTextSize(val){textSize=parseInt(val);document.getElementById('textSizeVal').textContent=val+'px';updatePreview()}
function updateCustomPreview(){const text=document.getElementById('customTextInput').value||'The quick brown fox jumps over the lazy dog';document.getElementById('customPreviewText').textContent=text;updatePreview()}
function showCompareModal(){const colors=[fgColor,bgColor,'#000000','#ffffff','#6366f1','#ec4899','#f59e0b','#10b981'];const grid=document.getElementById('compareGrid');let html='<div style="display:grid;grid-template-columns:repeat('+colors.length+',1fr);gap:4px;font-size:10px"><div></div>';colors.forEach(c=>{html+=`<div style="text-align:center;font-weight:var(--fw-semi);padding:4px">${c.toUpperCase().slice(0,7)}</div>`});colors.forEach((row,ri)=>{html+=`<div style="font-weight:var(--fw-semi);padding:4px;display:flex;align-items:center;font-size:10px"><div style="width:14px;height:14px;border-radius:3px;background:${row};margin-right:4px;border:1px solid var(--line)"></div>${row.toUpperCase().slice(0,7)}</div>`;colors.forEach((col,ci)=>{const ratio=ri===ci?'—':WCAG.contrastRatio(row,col).toFixed(1);const pass=ratio==='—'?'':parseFloat(ratio)>=4.5;html+=`<div style="text-align:center;padding:4px;border-radius:3px;background:${pass?'#dcfce7':'var(--wash)'};font-weight:var(--fw-semi);font-size:10px">${ratio}${ratio!=='—'?':1':''}</div>`})});html+='</div>';grid.innerHTML=html;document.getElementById('compareModal').classList.add('show')}
function showExportModal(){const ratio=WCAG.contrastRatio(fgColor,bgColor);const report=`WCAG Contrast Report\n${'='.repeat(40)}\nForeground: ${fgColor.toUpperCase()}\nBackground: ${bgColor.toUpperCase()}\nContrast Ratio: ${ratio.toFixed(2)}:1\n\nResults:\n  Large Text AA: ${ratio>=3?'PASS':'FAIL'}\n  Large Text AAA: ${ratio>=4.5?'PASS':'FAIL'}\n  Small Text AA: ${ratio>=4.5?'PASS':'FAIL'}\n  Small Text AAA: ${ratio>=7?'PASS':'FAIL'}\n  Graphics AA: ${ratio>=3?'PASS':'FAIL'}`;document.getElementById('exportContent').innerHTML=`<div style="background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-4);font-family:var(--font-mono);font-size:var(--fs-xs);white-space:pre-wrap;max-height:300px;overflow:auto;cursor:pointer;margin-bottom:var(--s-4)" onclick="copyToClipboard(this.textContent)">${report}</div><button class="btn-primary" style="width:100%;justify-content:center" onclick="copyToClipboard(\`${report.replace(/`/g,"\\`")}\`);showToast('Report copied!')">Copy Report to Clipboard</button>`;document.getElementById('exportModal').classList.add('show')}
function closeModals(){document.querySelectorAll('.modal-overlay').forEach(m=>m.classList.remove('show'))}
document.getElementById('fgPicker').addEventListener('input',e=>{fgColor=e.target.value;updateAll()});
document.getElementById('bgPicker').addEventListener('input',e=>{bgColor=e.target.value;updateAll()});
document.getElementById('fgHex').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;if(/^#[0-9a-fA-F]{6}$/.test(v)){fgColor=v;updateAll()}});
document.getElementById('bgHex').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;if(/^#[0-9a-fA-F]{6}$/.test(v)){bgColor=v;updateAll()}});
function swapColors(){[fgColor,bgColor]=[bgColor,fgColor];updateAll();showToast('Swapped')}
document.querySelectorAll('.result-tab').forEach(tab=>{tab.addEventListener('click',()=>{document.querySelectorAll('.result-tab').forEach(t=>t.classList.remove('active'));document.querySelectorAll('.tab-panel').forEach(p=>p.style.display='none');tab.classList.add('active');document.getElementById('panel-'+tab.dataset.tab).style.display=''})});
document.querySelectorAll('.target-chip').forEach(chip=>{chip.addEventListener('click',()=>{document.querySelectorAll('.target-chip').forEach(c=>c.classList.remove('active'));chip.classList.add('active');document.getElementById('targetRatio').value=chip.dataset.ratio;updateTarget()})});
document.getElementById('targetRatio').addEventListener('input',()=>{document.querySelectorAll('.target-chip').forEach(c=>c.classList.remove('active'));updateTarget()});
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModals()});
function copyToClipboard(text){tdtCopy(text).then(()=>showToast('Copied!'))}
function showToast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2000)}
initSlider('fg');initSlider('bg');updateAll();
TDT_CONTRAST_CHECKER_JS
,
		),
		'gradient-generator' => array(
			'title' => 'CSS Gradient Generator',
			'h1'    => 'CSS gradient generator',
			'desc'  => 'Build linear, radial and conic CSS gradients visually and copy the code. Multiple stops, live preview, no signup.',
			'lede'  => 'Build a gradient visually, adjust the stops and angle, and copy production-ready CSS. Everything runs in your browser.',
			'css' => <<<'TDT_GRADIENT_GENERATOR_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{box-sizing:border-box;margin:0;padding:0}.tdt-app, .tdt-app{min-height:100vh;font-family:var(--font-sans);background:var(--canvas);color:var(--ink)}.tdt-app{display:flex;flex-direction:column}.tdt-app .preview-area{width:100%;height:35vh;min-height:220px;position:relative;transition:background .3s var(--ease-spring)}.tdt-app .main-wrap{flex:1;max-width:1100px;width:100%;margin:0 auto;padding:0 var(--s-5) var(--s-8)}.tdt-app .controls-card{background:var(--paper);border-radius:var(--r-lg);box-shadow:0 4px 24px rgba(0,0,0,.06);padding:var(--s-6);margin-top:-40px;position:relative;z-index:2}.tdt-app .top-row{display:flex;gap:var(--s-5);align-items:flex-start;margin-bottom:var(--s-6);flex-wrap:wrap}.tdt-app .stops-section{flex:1;min-width:280px}.tdt-app .stops-bar-wrap{position:relative;height:40px;margin-bottom:var(--s-2)}.tdt-app .stops-bar{width:100%;height:20px;border-radius:10px;position:relative;cursor:pointer;border:2px solid var(--line)}.tdt-app .stops-bar-gradient{position:absolute;inset:0;border-radius:var(--r-sm)}.tdt-app .stop-handle{position:absolute;top:50%;width:20px;height:28px;border-radius:var(--r-sm);border:2.5px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.3);transform:translate(-50%,-50%);cursor:grab;z-index:5;transition:box-shadow .15s var(--ease-spring)}.tdt-app .stop-handle:hover{box-shadow:0 2px 12px rgba(0,0,0,.5)}.tdt-app .stop-handle.active{box-shadow:0 0 0 3px var(--accent),0 2px 12px rgba(0,0,0,.3)}.tdt-app .stops-labels{display:flex;justify-content:space-between}.tdt-app .stops-labels input{width:48px;padding:4px 6px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-xs);font-family:var(--font-mono);text-align:center;outline:none;background:var(--paper)}.tdt-app .stops-labels input:focus{border-color:var(--accent)}.tdt-app .type-toggle{display:flex;border:1.5px solid var(--line);border-radius:var(--r-sm);overflow:hidden}.tdt-app .type-btn{padding:var(--s-2) var(--s-5);font-size:var(--fs-sm);font-weight:var(--fw-semi);border:none;background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2);font-family:var(--font-sans)}.tdt-app .type-btn.active{background:var(--ink);color:var(--paper)}.tdt-app .type-btn:hover:not(.active){background:var(--wash)}.tdt-app .angle-section{display:flex;align-items:center;gap:var(--s-3)}.tdt-app .angle-dial{width:44px;height:44px;border-radius:50%;background:conic-gradient(from 0deg,var(--line),var(--line-2),var(--line),var(--line-2),var(--line));position:relative;cursor:pointer;border:2px solid var(--line)}.tdt-app .angle-dial::after{content:'';position:absolute;top:50%;left:50%;width:2px;height:18px;background:var(--ink);transform-origin:bottom center;transform:translate(-50%,-100%) rotate(var(--angle,90deg));border-radius:1px}.tdt-app .angle-input{width:52px;padding:6px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-sm);font-family:var(--font-mono);text-align:center;outline:none}.tdt-app .angle-input:focus{border-color:var(--accent)}.tdt-app .angle-label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi)}.tdt-app .presets-section{flex:1;min-width:200px}.tdt-app .preset-category{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi);margin-bottom:var(--s-2)}.tdt-app .presets-grid{display:flex;gap:var(--s-2);flex-wrap:wrap}.tdt-app .preset-swatch{width:36px;height:36px;border-radius:var(--r-sm);cursor:pointer;border:2px solid transparent;transition:.15s var(--ease-spring);flex-shrink:0}.tdt-app .preset-swatch:hover{transform:scale(1.1);border-color:var(--faint)}.tdt-app .preset-swatch.active{border-color:var(--ink);box-shadow:0 2px 8px rgba(0,0,0,.15)}.tdt-app .random-btn{width:36px;height:36px;border-radius:var(--r-sm);background:var(--wash);border:1.5px solid var(--line);color:var(--ink-2);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring);font-size:16px}.tdt-app .random-btn:hover{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .middle-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--s-5)}.tdt-app .picker-section{display:flex;flex-direction:column;gap:4px}.tdt-app .section-label{font-size:var(--fs-2xs);font-weight:var(--fw-bold);text-transform:uppercase;letter-spacing:var(--ls-caps);color:var(--faint);margin-bottom:var(--s-1)}.tdt-app .picker-canvas-wrap{position:relative;width:100%;aspect-ratio:1;border-radius:var(--r-sm);overflow:hidden;cursor:crosshair;border:1px solid var(--line)}.tdt-app .picker-canvas-wrap canvas{width:100%;height:100%;display:block}.tdt-app .picker-cursor{position:absolute;width:18px;height:18px;border-radius:50%;border:2.5px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4);transform:translate(-50%,-50%);pointer-events:none;z-index:2}.tdt-app .hue-slider-wrap{position:relative;height:18px;border-radius:9px;cursor:pointer;overflow:hidden;border:1px solid var(--line)}.tdt-app .hue-slider-wrap canvas{width:100%;height:100%;display:block}.tdt-app .hue-thumb{position:absolute;top:50%;width:10px;height:22px;border-radius:5px;border:2.5px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.3);transform:translate(-50%,-50%);pointer-events:none;z-index:2}.tdt-app .alpha-slider-wrap{position:relative;height:18px;border-radius:9px;cursor:pointer;overflow:hidden;border:1px solid var(--line)}.tdt-app .alpha-slider-wrap .checkerboard{position:absolute;inset:0;border-radius:var(--r-sm);background:repeating-conic-gradient(var(--line) 0% 25%,var(--paper) 0% 50%) 50%/10px 10px}.tdt-app .alpha-slider-wrap canvas{position:relative;width:100%;height:100%;display:block;z-index:1}.tdt-app .alpha-thumb{position:absolute;top:50%;width:10px;height:22px;border-radius:5px;border:2.5px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.3);transform:translate(-50%,-50%);pointer-events:none;z-index:3}.tdt-app .hex-rgba-section{display:flex;flex-direction:column;gap:var(--s-3)}.tdt-app .hex-input-wrap{display:flex;align-items:center;border:1.5px solid var(--line);border-radius:var(--r-sm);padding:var(--s-2) var(--s-3);gap:var(--s-2)}.tdt-app .hex-input-wrap:focus-within{border-color:var(--accent)}.tdt-app .hex-input{flex:1;border:none;outline:none;font-size:var(--fs-base);font-family:var(--font-mono);font-weight:var(--fw-bold);letter-spacing:.5px;background:transparent}.tdt-app .rgba-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:var(--s-2)}.tdt-app .rgba-field{display:flex;flex-direction:column;align-items:center;gap:2px}.tdt-app .rgba-field label{font-size:var(--fs-2xs);color:var(--faint);font-weight:var(--fw-semi)}.tdt-app .rgba-field input{width:100%;padding:6px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-sm);font-family:var(--font-mono);text-align:center;outline:none}.tdt-app .rgba-field input:focus{border-color:var(--accent)}.tdt-app .stops-list-section{display:flex;flex-direction:column;gap:var(--s-2)}.tdt-app .stop-row{display:flex;align-items:center;gap:var(--s-2);padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);border:1.5px solid var(--line);transition:.15s var(--ease-spring);cursor:pointer}.tdt-app .stop-row:hover{border-color:var(--faint)}.tdt-app .stop-row.active{border-color:var(--accent);background:var(--wash)}.tdt-app .stop-color-dot{width:28px;height:28px;border-radius:50%;border:2px solid var(--line);flex-shrink:0;position:relative;overflow:hidden}.tdt-app .stop-color-dot input[type=color]{position:absolute;inset:-6px;width:calc(100% + 12px);height:calc(100% + 12px);border:none;cursor:pointer}.tdt-app .stop-hex{flex:1;border:none;outline:none;font-size:var(--fs-sm);font-family:var(--font-mono);font-weight:var(--fw-medium);background:transparent;width:80px}.tdt-app .stop-pos{width:44px;padding:4px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-xs);font-family:var(--font-mono);text-align:center;outline:none}.tdt-app .stop-pos:focus{border-color:var(--accent)}.tdt-app .stop-remove{width:24px;height:24px;border-radius:50%;background:transparent;border:none;color:var(--faint);cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;transition:.15s var(--ease-spring)}.tdt-app .stop-remove:hover{background:#fee2e2;color:#dc2626}.tdt-app .add-stop-btn{display:flex;align-items:center;justify-content:center;gap:var(--s-2);padding:var(--s-2);border:1.5px dashed var(--line);border-radius:var(--r-sm);font-size:var(--fs-xs);font-weight:var(--fw-semi);color:var(--faint);cursor:pointer;transition:.15s var(--ease-spring);background:transparent;font-family:var(--font-sans)}.tdt-app .add-stop-btn:hover{border-color:var(--accent);color:var(--accent);background:var(--wash)}.tdt-app .css-output{background:#1e1e2e;border-radius:var(--r-lg);margin-top:var(--s-5);overflow:hidden}.tdt-app .css-header{display:flex;align-items:center;justify-content:space-between;padding:var(--s-4) var(--s-5);border-bottom:1px solid #2e2e3e;flex-wrap:wrap;gap:var(--s-2)}.tdt-app .css-title{font-family:var(--font-display);font-size:var(--fs-sm);font-weight:var(--fw-bold);color:#fff;letter-spacing:var(--ls-caps);text-transform:uppercase}.tdt-app .css-tabs{display:flex;gap:var(--s-1)}.tdt-app .css-tab{padding:4px 12px;border-radius:var(--r-sm);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1px solid #444;background:transparent;color:#888;cursor:pointer;transition:.15s;font-family:var(--font-sans)}.tdt-app .css-tab.active{background:var(--accent);border-color:var(--accent);color:#fff}.tdt-app .compat-toggle{display:flex;align-items:center;gap:var(--s-2);cursor:pointer;user-select:none}.tdt-app .compat-toggle input{display:none}.tdt-app .compat-check{width:18px;height:18px;border-radius:var(--r-sm);border:1.5px solid #555;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring)}.tdt-app .compat-toggle input:checked+.compat-check{background:var(--accent);border-color:var(--accent)}.tdt-app .compat-toggle input:checked+.compat-check::after{content:'\2713';color:#fff;font-size:12px;font-weight:var(--fw-bold)}.tdt-app .compat-label{font-size:var(--fs-xs);color:#999}.tdt-app .css-code{padding:var(--s-4) var(--s-5);font-family:var(--font-mono);font-size:var(--fs-sm);line-height:1.8;color:#a6e3a1;overflow-x:auto;counter-reset:line;max-height:200px;overflow-y:auto}.tdt-app .css-code .line{display:block;position:relative;padding-left:36px;white-space:pre-wrap}.tdt-app .css-code .line::before{counter-increment:line;content:counter(line);position:absolute;left:0;width:28px;text-align:right;color:#585b70;font-size:var(--fs-xs)}.tdt-app .css-code .prop{color:#89b4fa}.tdt-app .css-code .val{color:#a6e3a1}.tdt-app .copy-btn{display:flex;align-items:center;justify-content:center;gap:var(--s-2);width:calc(100% - var(--s-5)*2);margin:var(--s-4) var(--s-5) var(--s-5);padding:var(--s-3);border-radius:var(--r-sm);background:var(--paper);border:none;font-size:var(--fs-base);font-weight:var(--fw-bold);color:var(--ink);cursor:pointer;transition:.15s var(--ease-spring);font-family:var(--font-sans)}.tdt-app .copy-btn:hover{background:var(--wash);transform:translateY(-1px)}.tdt-app .copy-btn svg{width:18px;height:18px}.tdt-app .anim-toggle{display:flex;align-items:center;gap:var(--s-2);margin-top:var(--s-3);padding:var(--s-3);background:var(--wash);border-radius:var(--r-sm);border:1px solid var(--line)}.tdt-app .anim-toggle label{font-size:var(--fs-xs);color:var(--sub);font-weight:var(--fw-medium);cursor:pointer;display:flex;align-items:center;gap:var(--s-2)}.tdt-app .anim-toggle input[type=checkbox]{accent-color:var(--accent)}.tdt-app .anim-speed{display:flex;align-items:center;gap:var(--s-2);margin-left:auto}.tdt-app .anim-speed label{font-size:var(--fs-2xs);color:var(--faint)}.tdt-app .anim-speed input{width:60px;padding:4px;border:1px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-xs);font-family:var(--font-mono);text-align:center;outline:none}
@keyframes gradientShift{0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%}}.tdt-app .animated{background-size:200% 200%!important;animation:gradientShift var(--anim-speed,3s) ease infinite!important}.tdt-app .toast{position:fixed;bottom:var(--s-6);left:50%;transform:translateX(-50%) translateY(80px);background:var(--ink);color:var(--paper);padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-sm);z-index:200;transition:.3s var(--ease-spring);pointer-events:none}.tdt-app .toast.show{transform:translateX(-50%) translateY(0)}
@media(max-width:800px){.tdt-app .preview-area{height:25vh;min-height:160px}.tdt-app .controls-card{padding:var(--s-4);margin-top:-30px;border-radius:var(--r)}.tdt-app .top-row{flex-direction:column}.tdt-app .middle-row{grid-template-columns:1fr}.tdt-app .presets-section{min-width:auto}.tdt-app .picker-canvas-wrap{max-width:250px}}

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

/* These were authored as full-viewport apps: html/body carried height:100%
   and overflow:hidden, and inner panels used 100vh. Inside a page that has a
   header, footer and its own scroll, that has to become a bounded box.

   A fixed height (not min-height) is deliberate: it reserves the space before
   the JS runs, so the tool cannot push the footer down as it initialises.
   That is the difference between a good and a bad CLS score here.

   `position:relative; z-index:0` is the important line. The site header is
   sticky at z-index 200; these tools ship modals at 100 and toasts at 200, so
   a tool modal opened UNDER the header and a toast tied with it. Making
   .tdt-app its own stacking context makes every z-index inside it local, so
   the tool can never fight the site chrome again. `contain:layout paint` also
   makes this the containing block for the tools' position:fixed overlays, so
   they land inside the app rather than over the whole viewport — which is what
   you want from a tool embedded in a page. */
.tdt-app{
  position:relative;
  z-index:0;
  height:clamp(620px, 86vh, 1040px);
  overflow:hidden;
  border:1px solid var(--glass-border);
  border-radius:var(--r-xl);
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  box-shadow:var(--glass-shadow), inset 0 1px 0 var(--glass-hi);
  contain:layout paint;
}

/* Break the app out of the prose column. These are workspaces, not
   paragraphs — Adobe's colour wheel is the hero of its page and this should
   be too. Clamped so it never exceeds the site's --max grid. */
.tdt-app{
  width:min(100vw - (2 * var(--gutter)), var(--max));
  max-width:none;
  margin-inline:auto;
  margin-block:var(--s-6);
}
.single .entry-content > .tdt-app,
.page .entry-content > .tdt-app{ max-width:none; }

.tdt-app .canvas-panel,
.tdt-app .preview-panel,
.tdt-app .controls,
.tdt-app .sidebar{ height:100%; max-height:100%; min-height:0; }

/* The wheel was a fixed 280px on every screen — small enough that picking a
   hue is fiddly, and far from the hero element it is in Adobe's colour wheel.
   It is an <svg> with a viewBox, so scaling the wrapper scales the drawing
   cleanly with no JS change. */
.tdt-app .wheel-wrap{
  width:clamp(280px, 46vmin, 520px) !important;
  height:clamp(280px, 46vmin, 520px) !important;
}
.tdt-app .wheel-wrap > svg,
.tdt-app #colorWheel{ width:100%; height:100%; display:block; }

/* Harmony tiles: Adobe shows these as generously sized diagram tiles, and at
   40px ours were cramped enough that the diagrams were hard to read. */
.tdt-app .harmony-btn{
  width:52px; height:52px;
  border-radius:var(--r);
}
.tdt-app .harmony-row{ gap:var(--s-3); }

/* Tool chrome picks up the site's glass treatment so it reads as part of the
   site rather than an embedded iframe. Deliberately limited to a handful of
   chrome surfaces — never repeated across list items, per the performance
   rule that keeps backdrop-filter off the 473-card grid. */
.tdt-app .sidebar,
.tdt-app .controls,
.tdt-app .controls-card,
.tdt-app .toolbar{
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  border-color:var(--glass-border);
}
.tdt-app .swatch-card{ border-radius:var(--r-lg); }

@media(max-width:900px){
  /* Stacked, and tall enough that the wheel and the swatches are both usable
     without the panels collapsing into slivers. */
  .tdt-app{
    height:auto;
    min-height:auto;
    overflow:visible;
    width:auto;
    margin-inline:0;
    border-radius:var(--r-lg);
  }
  .tdt-app .canvas-panel,
  .tdt-app .preview-panel,
  .tdt-app .controls,
  .tdt-app .sidebar{ height:auto; max-height:none; }
  .tdt-app .color-wheel,
  .tdt-app .wheel,
  .tdt-app #colorWheel{
    width:min(78vw, 340px) !important;
    height:min(78vw, 340px) !important;
  }
  /* Touch targets. 44px is the accessibility floor and several of these
     shipped at 28-32px. */
  .tdt-app button,
  .tdt-app .tab,
  .tdt-app .tiny-btn{ min-height:44px; }
}
TDT_GRADIENT_GENERATOR_CSS
,
			'html' => <<<'TDT_GRADIENT_GENERATOR_HTML'
<div class="preview-area" id="previewArea"></div>
<div class="main-wrap">
  <div class="controls-card">
    <div class="top-row">
      <div class="stops-section">
        <div class="stops-bar-wrap"><div class="stops-bar" id="stopsBar"><div class="stops-bar-gradient" id="stopsBarGradient"></div></div><div id="stopHandles"></div></div>
        <div class="stops-labels"><input type="number" id="stopLabelStart" min="0" max="100" value="0"><input type="number" id="stopLabelEnd" min="0" max="100" value="100"></div>
        <div class="anim-toggle"><label><input type="checkbox" id="animCheck" onchange="toggleAnimation()"> Animate</label><div class="anim-speed"><label>Speed</label><input type="number" id="animSpeed" value="3" min="1" max="20" onchange="updateAnimSpeed()">s</div></div>
      </div>
      <div><div class="type-toggle"><button class="type-btn active" data-type="linear">Linear</button><button class="type-btn" data-type="radial">Radial</button><button class="type-btn" data-type="conic">Conic</button></div></div>
      <div class="angle-section"><div><div class="angle-dial" id="angleDial"></div><div class="angle-label" style="text-align:center;margin-top:4px">Ang</div></div><div><input type="number" class="angle-input" id="angleInput" min="0" max="360" value="90"><div class="angle-label" style="text-align:center;margin-top:4px">Deg</div></div></div>
      <div class="presets-section">
        <div style="display:flex;align-items:center;gap:var(--s-2);margin-bottom:var(--s-2)"><span class="preset-category" style="margin:0">Presets</span><button class="random-btn" onclick="randomGradient()" title="Random gradient">&#127922;</button></div>
        <div class="presets-grid" id="presets"></div>
      </div>
    </div>
    <div class="middle-row">
      <div class="picker-section">
        <div class="section-label">Picker</div>
        <div class="picker-canvas-wrap" id="pickerWrap"><canvas id="pickerCanvas"></canvas><div class="picker-cursor" id="pickerCursor"></div></div>
        <div style="height:var(--s-2)"></div>
        <div class="hue-slider-wrap" id="hueSliderWrap"><canvas id="hueCanvas"></canvas><div class="hue-thumb" id="hueThumb"></div></div>
        <div style="height:var(--s-2)"></div>
        <div class="alpha-slider-wrap" id="alphaSliderWrap"><div class="checkerboard"></div><canvas id="alphaCanvas"></canvas><div class="alpha-thumb" id="alphaThumb"></div></div>
      </div>
      <div class="hex-rgba-section">
        <div class="section-label">Hex</div>
        <div class="hex-input-wrap"><input type="text" class="hex-input" id="hexInput" value="#630E33" maxlength="9" spellcheck="false"></div>
        <div class="section-label" style="margin-top:var(--s-3)">RGBA</div>
        <div class="rgba-grid"><div class="rgba-field"><label>R</label><input type="number" id="rInput" min="0" max="255" value="99"></div><div class="rgba-field"><label>G</label><input type="number" id="gInput" min="0" max="255" value="14"></div><div class="rgba-field"><label>B</label><input type="number" id="bInput" min="0" max="255" value="51"></div><div class="rgba-field"><label>A</label><input type="number" id="aInput" min="0" max="100" value="100"></div></div>
      </div>
      <div class="stops-list-section">
        <div class="section-label">Stops</div>
        <div id="stopsList"></div>
        <button class="add-stop-btn" onclick="addStop()">+ Add Stop</button>
      </div>
    </div>
  </div>
  <div class="css-output">
    <div class="css-header">
      <span class="css-title">CSS</span>
      <div class="css-tabs"><button class="css-tab active" onclick="setCSSTab('css',this)">CSS</button><button class="css-tab" onclick="setCSSTab('vars',this)">CSS Vars</button><button class="css-tab" onclick="setCSSTab('tailwind',this)">Tailwind</button><button class="css-tab" onclick="setCSSTab('scss',this)">SCSS</button></div>
      <label class="compat-toggle"><input type="checkbox" id="compatCheck"><span class="compat-check"></span><span class="compat-label">IE6+</span></label>
    </div>
    <div class="css-code" id="cssCode"></div>
    <button class="copy-btn" onclick="copyOutput()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>Copy to clipboard</button>
  </div>
</div>
<div class="toast" id="toast"></div>
TDT_GRADIENT_GENERATOR_HTML
,
			'js' => <<<'TDT_GRADIENT_GENERATOR_JS'
function tdtCopy(text){
  function legacy(){
    try{
      var ta=document.createElement('textarea');
      ta.value=text;
      ta.setAttribute('readonly','');
      ta.style.cssText='position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var ok=document.execCommand('copy');
      document.body.removeChild(ta);
      return ok;
    }catch(e){ return false; }
  }
  if (navigator.clipboard && window.isSecureContext) {
    return navigator.clipboard.writeText(text)
      .then(function(){ return true; })
      .catch(function(){ return legacy(); });
  }
  return Promise.resolve(legacy());
}

/* A detached <a download> click is unreliable in Chrome and a no-op in
   Firefox. The element has to be in the document. */
function tdtDownload(href, filename){
  var a=document.createElement('a');
  a.href=href;
  a.download=filename;
  a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){
    if (a.parentNode) { a.parentNode.removeChild(a); }
  }, 0);
}


const C={hexToRgb(h){h=h.replace('#','');if(h.length===3)h=h[0]+h[0]+h[1]+h[1]+h[2]+h[2];const n=parseInt(h,16);return[(n>>16)&255,(n>>8)&255,n&255]},rgbToHex(r,g,b){return'#'+[r,g,b].map(x=>Math.max(0,Math.min(255,Math.round(x))).toString(16).padStart(2,'0')).join('')},rgbToHsl(r,g,b){r/=255;g/=255;b/=255;const max=Math.max(r,g,b),min=Math.min(r,g,b);let h,s,l=(max+min)/2;if(max===min){h=s=0}else{const d=max-min;s=l>.5?d/(2-max-min):d/(max+min);switch(max){case r:h=((g-b)/d+(g<b?6:0))/6;break;case g:h=((b-r)/d+2)/6;break;case b:h=((r-g)/d+4)/6;break}}return[h*360,s*100,l*100]},hslToRgb(h,s,l){h/=360;s/=100;l/=100;let r,g,b;if(s===0){r=g=b=l}else{const q=l<.5?l*(1+s):l+s-l*s,p=2*l-q;const hue=(p,q,t)=>{if(t<0)t++;if(t>1)t--;if(t<1/6)return p+(q-p)*6*t;if(t<.5)return q;if(t<2/3)return p+(q-p)*(2/3-t)*6;return p};r=hue(p,q,h+1/3);g=hue(p,q,h);b=hue(p,q,h-1/3)}return[Math.round(r*255),Math.round(g*255),Math.round(b*255)]},hslToHex(h,s,l){const[r,g,b]=this.hslToRgb(h,s,l);return this.rgbToHex(r,g,b)},hexToHsl(hex){const[r,g,b]=this.hexToRgb(hex);return this.rgbToHsl(r,g,b)}};
let stops=[{color:'#630E33',pos:0},{color:'#94BBE9',pos:100}],activeStop=0,gradType='linear',angle=90,pickerHue=330,pickerSat=82,pickerLit=27,pickerAlpha=100,currentCSS='css';
const presetCategories={Warm:[['#f5576c','#ff6a00'],['#fa709a','#fee140'],['#fccb90','#d57eeb'],['#ff9a9e','#fecfef']],Cool:[['#667eea','#764ba2'],['#4facfe','#00f2fe'],['#43e97b','#38f9d7'],['#00cdac','#8ddad5']],Vivid:[['#f093fb','#f5576c'],['#4facfe','#00f2fe'],['#fa709a','#fee140'],['#a18cd1','#fbc2eb']],Muted:[['#e0c3fc','#8ec5fc'],['#d4afc9','#8e9eab'],['#bdc2e8','#bdc2e8'],['#e8dcd4','#d4c5b9']]};

function getCSS(){const sorted=[...stops].sort((a,b)=>a.pos-b.pos);const cs=sorted.map(s=>{const[r,g,b]=C.hexToRgb(s.color);return`rgba(${r}, ${g}, ${b}, 1) ${s.pos}%`}).join(', ');if(gradType==='linear')return`linear-gradient(${angle}deg, ${cs})`;if(gradType==='radial')return`radial-gradient(circle, ${cs})`;return`conic-gradient(from ${angle}deg, ${cs})`}
function getCSSVars(){const sorted=[...stops].sort((a,b)=>a.pos-b.pos);return`:root {\n${sorted.map((s,i)=>`  --gradient-${i+1}: ${s.color};`).join('\n')}\n  --gradient: ${getCSS()};\n}`}
function getTailwind(){const c=[...stops].sort((a,b)=>a.pos-b.pos);const dirMap={0:'to-r',45:'to-br',90:'to-b',135:'to-bl',180:'to-l',225:'to-tl',270:'to-t',315:'to-tr'};return`// tailwind.config.js\nmodule.exports = {\n  theme: {\n    extend: {\n      backgroundImage: {\n        'custom-gradient': '${getCSS()}',\n      }\n    }\n  }\n}`}
function getSCSS(){const sorted=[...stops].sort((a,b)=>a.pos-b_pos);const vars=sorted.map((s,i)=>`$gradient-${i+1}: ${s.color};`).join('\n');return`${vars}\n\n$gradient: ${getCSS()};\n\n// Usage: background: $gradient;`}

function renderAll(){const css=getCSS(),fb=[...stops].sort((a,b)=>a.pos-b.pos)[0].color;document.getElementById('previewArea').style.background=css;document.getElementById('stopsBarGradient').style.background=`linear-gradient(90deg, ${[...stops].sort((a,b)=>a.pos-b.pos).map(s=>s.color+' '+s.pos+'%').join(', ')})`;renderHandles();renderStopsList();renderCSS();updateAngleDial();renderPresets()}
function renderHandles(){const wrap=document.getElementById('stopHandles');wrap.innerHTML='';stops.forEach((s,i)=>{const h=document.createElement('div');h.className='stop-handle'+(i===activeStop?' active':'');h.style.left=s.pos+'%';h.style.background=s.color;h.style.position='absolute';h.style.top='10px';h.onmousedown=e=>{activeStop=i;startHandleDrag(e,i);renderAll()};h.ontouchstart=e=>{activeStop=i;startHandleDrag(e.touches[0],i);renderAll()};wrap.appendChild(h)})}
let dragHandle=null;
function startHandleDrag(e,i){dragHandle=i;const bar=document.getElementById('stopsBar');function onMove(ev){const rect=bar.getBoundingClientRect();stops[i].pos=Math.max(0,Math.min(100,Math.round(((ev.clientX||ev.pageX)-rect.left)/rect.width*100)));renderAll()}function onUp(){dragHandle=null;document.removeEventListener('mousemove',onMove);document.removeEventListener('mouseup',onUp)}document.addEventListener('mousemove',onMove);document.addEventListener('mouseup',onUp)}
document.getElementById('stopsBar').addEventListener('click',e=>{const rect=e.currentTarget.getBoundingClientRect();const pct=Math.round((e.clientX-rect.left)/rect.width*100);const sorted=[...stops].sort((a,b)=>a.pos-b.pos);let closest=0,minDist=999;sorted.forEach((s,i)=>{const d=Math.abs(s.pos-pct);if(d<minDist){minDist=d;closest=i}});activeStop=stops.indexOf(sorted[closest]);updatePickerFromColor(stops[activeStop].color);renderAll()});
function renderStopsList(){document.getElementById('stopsList').innerHTML=stops.map((s,i)=>`<div class="stop-row${i===activeStop?' active':''}" onclick="selectStop(${i})"><div class="stop-color-dot" style="background:${s.color}"><input type="color" value="${s.color}" onchange="changeStopColor(${i},this.value)"></div><input class="stop-hex" value="${s.color.toUpperCase()}" onchange="changeStopColor(${i},this.value)" spellcheck="false"><input class="stop-pos" type="number" min="0" max="100" value="${s.pos}" onchange="changeStopPos(${i},this.value)">${stops.length>2?`<button class="stop-remove" onclick="event.stopPropagation();removeStop(${i})">&times;</button>`:''}</div>`).join('')}
function selectStop(i){activeStop=i;updatePickerFromColor(stops[i].color);renderAll()}
function changeStopColor(i,v){if(/^#?[0-9a-fA-F]{3,8}$/.test(v)){if(!v.startsWith('#'))v='#'+v;stops[i].color=v;updatePickerFromColor(v);renderAll()}}
function changeStopPos(i,v){stops[i].pos=Math.max(0,Math.min(100,parseInt(v)||0));renderAll()}
function removeStop(i){if(stops.length<=2)return;stops.splice(i,1);if(activeStop>=stops.length)activeStop=stops.length-1;renderAll()}
function addStop(){const sorted=[...stops].sort((a,b)=>a.pos-b.pos);let newPos=50;for(let i=0;i<sorted.length-1;i++){newPos=Math.round((sorted[i].pos+sorted[i+1].pos)/2);break}stops.push({color:'#888888',pos:newPos});activeStop=stops.length-1;updatePickerFromColor('#888888');renderAll()}
function renderCSS(){let code;switch(currentCSS){case'vars':code=getCSSVars();break;case'tailwind':code=getTailwind();break;case'scss':try{code=getSCSS()}catch(e){code=getCSSVars()}break;default:code=getCSS();if(document.getElementById('compatCheck').checked){const sorted=[...stops].sort((a,b)=>a.pos-b.pos);const ie=sorted.map(s=>s.color+' '+s.pos+'%').join(', ');code+=`\n/* Fallback */\nbackground: ${sorted[0].color};\n/* Webkit */\nbackground: -webkit-linear-gradient(left, ${ie});\n/* Mozilla */\nbackground: -moz-linear-gradient(right, ${ie});\n/* MS */\nbackground: -ms-linear-gradient(left, ${ie});`}}document.getElementById('cssCode').innerHTML=code.split('\n').map((l,i)=>`<span class="line"><span class="val">${l.replace(/</g,'&lt;')}</span></span>`).join('')}
function setCSSTab(tab,el){currentCSS=tab;document.querySelectorAll('.css-tab').forEach(t=>t.classList.remove('active'));el.classList.add('active');renderCSS()}
document.getElementById('compatCheck').addEventListener('change',renderCSS);
function copyOutput(){let code;switch(currentCSS){case'vars':code=getCSSVars();break;case'tailwind':code=getTailwind();break;case'scss':try{code=getSCSS()}catch(e){code=getCSSVars()}break;default:code='background: '+getCSS()+';'}tdtCopy(code).then(()=>showToast('Copied to clipboard!'))}
function showToast(m){const t=document.getElementById('toast');t.textContent=m;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2000)}

/* Random gradient */
function randomGradient(){const randColor=()=>'#'+Math.floor(Math.random()*16777215).toString(16).padStart(6,'0');const count=2+Math.floor(Math.random()*3);stops=[];for(let i=0;i<count;i++){stops.push({color:randColor(),pos:Math.round(i/(count-1)*100)})}activeStop=0;updatePickerFromColor(stops[0].color);angle=Math.floor(Math.random()*360);document.getElementById('angleInput').value=angle;renderAll();showToast('Random gradient generated')}

/* Animation */
function toggleAnimation(){const preview=document.getElementById('previewArea');if(document.getElementById('animCheck').checked){preview.classList.add('animated');updateAnimSpeed()}else{preview.classList.remove('animated')}}
function updateAnimSpeed(){document.getElementById('previewArea').style.setProperty('--anim-speed',document.getElementById('animSpeed').value+'s')}

/* Presets */
function renderPresets(){const el=document.getElementById('presets');const allPresets=Object.values(presetCategories).flat();el.innerHTML=allPresets.map((p,i)=>`<div class="preset-swatch" style="background:linear-gradient(135deg,${p[0]},${p[1]})" onclick="applyPreset(${i})" title="${p[0]} to ${p[1]}"></div>`).join('')+'<button class="random-btn" onclick="randomGradient()" title="Random">&#127922;</button>'}
function applyPreset(i){const all=Object.values(presetCategories).flat();const p=all[i];if(!p)return;stops=[{color:p[0],pos:0},{color:p[1],pos:100}];activeStop=0;updatePickerFromColor(p[0]);renderAll()}

/* Angle */
document.getElementById('angleInput').addEventListener('input',e=>{angle=Math.max(0,Math.min(360,parseInt(e.target.value)||0));renderAll()});
function updateAngleDial(){document.getElementById('angleDial').style.setProperty('--angle',angle+'deg');document.getElementById('angleInput').value=angle}
document.getElementById('angleDial').addEventListener('mousedown',startAngleDrag);
document.getElementById('angleDial').addEventListener('touchstart',e=>{startAngleDrag(e.touches[0])},{passive:true});
function startAngleDrag(e){function move(ev){const dial=document.getElementById('angleDial'),rect=dial.getBoundingClientRect();let a=Math.atan2(ev.clientY-rect.top-rect.height/2,ev.clientX-rect.left-rect.width/2)*180/Math.PI+90;if(a<0)a+=360;angle=Math.round(a)%360;renderAll()}function up(){document.removeEventListener('mousemove',move);document.removeEventListener('mouseup',up)}move(e);document.addEventListener('mousemove',move);document.addEventListener('mouseup',up)}

/* Color picker */
let pickerDragging=false;
function drawPicker(){const cv=document.getElementById('pickerCanvas'),ctx=cv.getContext('2d'),wrap=document.getElementById('pickerWrap');cv.width=wrap.clientWidth*2;cv.height=wrap.clientHeight*2;const w=cv.width,h=cv.height;const[r,g,b]=C.hslToRgb(pickerHue,100,50);const gradH=ctx.createLinearGradient(0,0,w,0);gradH.addColorStop(0,'#fff');gradH.addColorStop(1,C.rgbToHex(r,g,b));ctx.fillStyle=gradH;ctx.fillRect(0,0,w,h);const gradV=ctx.createLinearGradient(0,0,0,h);gradV.addColorStop(0,'rgba(0,0,0,0)');gradV.addColorStop(1,'#000');ctx.fillStyle=gradV;ctx.fillRect(0,0,w,h);document.getElementById('pickerCursor').style.left=(pickerSat/100*w/2)+'px';document.getElementById('pickerCursor').style.top=((1-pickerLit/100)*h/2)+'px'}
function drawHue(){const cv=document.getElementById('hueCanvas'),ctx=cv.getContext('2d'),wrap=document.getElementById('hueSliderWrap');cv.width=wrap.clientWidth*2;cv.height=wrap.clientHeight*2;const grad=ctx.createLinearGradient(0,0,cv.width,0);for(let i=0;i<=360;i+=30)grad.addColorStop(i/360,C.hslToHex(i,100,50));ctx.fillStyle=grad;ctx.fillRect(0,0,cv.width,cv.height);document.getElementById('hueThumb').style.left=(pickerHue/360*100)+'%'}
function drawAlpha(){const cv=document.getElementById('alphaCanvas'),ctx=cv.getContext('2d'),wrap=document.getElementById('alphaSliderWrap');cv.width=wrap.clientWidth*2;cv.height=wrap.clientHeight*2;const[r,g,b]=C.hslToRgb(pickerHue,pickerSat,pickerLit);const grad=ctx.createLinearGradient(0,0,cv.width,0);grad.addColorStop(0,`rgba(${r},${g},${b},0)`);grad.addColorStop(1,`rgba(${r},${g},${b},1)`);ctx.fillStyle=grad;ctx.fillRect(0,0,cv.width,cv.height);document.getElementById('alphaThumb').style.left=pickerAlpha+'%'}
document.getElementById('pickerWrap').addEventListener('mousedown',e=>{pickerDragging='picker';handlePicker(e)});
document.getElementById('hueSliderWrap').addEventListener('mousedown',e=>{pickerDragging='hue';handleHue(e)});
document.getElementById('alphaSliderWrap').addEventListener('mousedown',e=>{pickerDragging='alpha';handleAlpha(e)});
document.addEventListener('mousemove',e=>{if(pickerDragging==='picker')handlePicker(e);if(pickerDragging==='hue')handleHue(e);if(pickerDragging==='alpha')handleAlpha(e)});
document.addEventListener('mouseup',()=>pickerDragging=false);
document.getElementById('pickerWrap').addEventListener('touchstart',e=>{pickerDragging='picker';handlePicker(e.touches[0])},{passive:true});
document.getElementById('hueSliderWrap').addEventListener('touchstart',e=>{pickerDragging='hue';handleHue(e.touches[0])},{passive:true});
document.getElementById('alphaSliderWrap').addEventListener('touchstart',e=>{pickerDragging='alpha';handleAlpha(e.touches[0])},{passive:true});
document.addEventListener('touchmove',e=>{if(pickerDragging==='picker')handlePicker(e.touches[0]);if(pickerDragging==='hue')handleHue(e.touches[0]);if(pickerDragging==='alpha')handleAlpha(e.touches[0])});
document.addEventListener('touchend',()=>pickerDragging=false);
function handlePicker(e){const rect=document.getElementById('pickerWrap').getBoundingClientRect();pickerSat=Math.round(Math.max(0,Math.min(1,(e.clientX-rect.left)/rect.width))*100);pickerLit=Math.round((1-Math.max(0,Math.min(1,(e.clientY-rect.top)/rect.height)))*100);updateColorFromPicker()}
function handleHue(e){const rect=document.getElementById('hueSliderWrap').getBoundingClientRect();pickerHue=Math.round(Math.max(0,Math.min(1,(e.clientX-rect.left)/rect.width))*360);updateColorFromPicker()}
function handleAlpha(e){const rect=document.getElementById('alphaSliderWrap').getBoundingClientRect();pickerAlpha=Math.round(Math.max(0,Math.min(1,(e.clientX-rect.left)/rect.width))*100);updateColorFromPicker()}
function updateColorFromPicker(){const hex=C.hslToHex(pickerHue,pickerSat,pickerLit);if(stops[activeStop])stops[activeStop].color=hex;updateInputsFromColor(hex);drawPicker();drawHue();drawAlpha();renderAll()}
function updatePickerFromColor(hex){const[h,s,l]=C.hexToHsl(hex);pickerHue=h;pickerSat=s;pickerLit=l;updateInputsFromColor(hex);drawPicker();drawHue();drawAlpha()}
function updateInputsFromColor(hex){const[r,g,b]=C.hexToRgb(hex);document.getElementById('hexInput').value=hex.toUpperCase();document.getElementById('rInput').value=r;document.getElementById('gInput').value=g;document.getElementById('bInput').value=b;document.getElementById('aInput').value=pickerAlpha}
document.getElementById('hexInput').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;if(/^#?[0-9a-fA-F]{3,8}$/.test(v)){if(stops[activeStop])stops[activeStop].color=v;updatePickerFromColor(v);renderAll()}});
['rInput','gInput','bInput'].forEach(id=>{document.getElementById(id).addEventListener('input',()=>{const r=parseInt(document.getElementById('rInput').value)||0,g=parseInt(document.getElementById('gInput').value)||0,b=parseInt(document.getElementById('bInput').value)||0;const hex=C.rgbToHex(r,g,b);if(stops[activeStop])stops[activeStop].color=hex;updatePickerFromColor(hex);renderAll()})});
document.getElementById('aInput').addEventListener('input',e=>{pickerAlpha=Math.max(0,Math.min(100,parseInt(e.target.value)||0));drawAlpha()});
document.getElementById('stopLabelStart').addEventListener('change',e=>{const sorted=[...stops].sort((a,b)=>a.pos-b.pos);if(sorted[0])sorted[0].pos=parseInt(e.target.value)||0;renderAll()});
document.getElementById('stopLabelEnd').addEventListener('change',e=>{const sorted=[...stops].sort((a,b)=>a.pos-b.pos);if(sorted[sorted.length-1])sorted[sorted.length-1].pos=parseInt(e.target.value)||100;renderAll()});
document.querySelectorAll('.type-btn').forEach(b=>{b.addEventListener('click',()=>{document.querySelectorAll('.type-btn').forEach(x=>x.classList.remove('active'));b.classList.add('active');gradType=b.dataset.type;renderAll()})});

renderPresets();updatePickerFromColor('#630E33');renderAll();
window.addEventListener('resize',()=>{drawPicker();drawHue();drawAlpha()});
TDT_GRADIENT_GENERATOR_JS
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

	/* Tool switcher. Someone who came for the contrast checker very often wants
	   the palette generator next, and vice versa — leaving them to find the
	   footer for that is a wasted hop. Rendered here rather than in page
	   content so all three stay in sync automatically when a tool is added. */
	$nav = array(
		'palette-generator'  => array( 'Palette generator',  '/color-palette-generator/' ),
		'contrast-checker'   => array( 'Contrast checker',   '/color-contrast-checker/' ),
		'gradient-generator' => array( 'Gradient generator', '/css-gradient-generator/' ),
	);

	$out = '<nav class="tdt-app-switch" aria-label="Free browser tools">';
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

	$out .= '<div class="tdt-app tdt-app--' . esc_attr( $slug ) . '"';
	$out .= ' data-app="' . esc_attr( $slug ) . '">';
	$out .= $app['html'];
	$out .= '</div>';

	/* A no-JS fallback keeps the page honest for crawlers and for anyone with
	   scripting off, rather than showing an empty box. */
	$out .= '<noscript><p class="tdt-app-noscript">This tool runs in your browser '
		. 'and needs JavaScript enabled. Nothing is uploaded or stored on our '
		. 'servers either way.</p></noscript>';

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
/* Tool switcher — same glass treatment as the site header, so it reads as
   site chrome rather than something bolted on. */
.tdt-app-switch{
  display:flex; flex-wrap:wrap; gap:var(--s-2);
  width:min(100vw - (2 * var(--gutter)), var(--max));
  margin:var(--s-5) auto var(--s-3);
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

@media(max-width:900px){
  .tdt-app-switch{ width:auto; margin-inline:0; }
  .tdt-app-switch__item{ flex:1 1 100%; }
}
CSS;
}

/* JS in wp_footer. Never in shortcode output — see the header comment. */
add_action( 'wp_footer', function () {
	$queued = tdt_app_queue();
	if ( ! $queued ) { return; }
	$apps = tdt_apps();
	foreach ( $queued as $slug ) {
		if ( ! isset( $apps[ $slug ] ) ) { continue; }
		echo "<script id=\"tdt-app-js-" . esc_attr( $slug ) . "\">\n";
		echo $apps[ $slug ]['js'];
		echo "\n</script>\n";
	}
}, 20 );

/* ------------------------------------------------------ usage analytics

   Consent-gated, matching how GA4 is already loaded on this site (snippet 13).
   If the visitor has not consented, gtag simply does not exist and every call
   here is a no-op — no queue, no fallback, nothing retained.

   Only interaction counts are recorded. No colour values, no palettes, no
   inputs of any kind leave the browser: what someone is designing is their
   business, and the privacy policy says nothing is collected, so nothing is. */
add_action( 'wp_footer', function () {
	if ( ! tdt_app_queue() ) { return; }
	?>
<script id="tdt-app-analytics">
(function(){
  var app = document.querySelector('.tdt-app');
  if (!app) { return; }
  var slug = app.getAttribute('data-app') || 'unknown';

  function track(action, label){
    if (typeof window.gtag !== 'function') { return; }   /* no consent, no-op */
    window.gtag('event', action, {
      event_category: 'interactive_tool',
      event_label: slug + (label ? ':' + label : '')
    });
  }

  /* Engagement, not a pageview: did they actually scroll the tool into view. */
  var seen = false;
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function(entries){
      entries.forEach(function(e){
        if (e.isIntersecting && !seen) { seen = true; track('tool_view'); io.disconnect(); }
      });
    }, { threshold: 0.4 });
    io.observe(app);
  }

  /* First meaningful interaction, once per session per tool. */
  var engaged = false;
  ['click','input','change'].forEach(function(evt){
    app.addEventListener(evt, function(){
      if (engaged) { return; }
      engaged = true;
      track('tool_engage');
    }, { passive: true, once: false });
  });

  /* Completion proxy: copying output is the point of all three tools. */
  app.addEventListener('click', function(e){
    var t = e.target.closest('button, .copy-menu-item, .swatch-card');
    if (!t) { return; }
    var txt = (t.textContent || '').toLowerCase();
    if (txt.indexOf('copy') > -1 || t.classList.contains('copy-menu-item')) {
      track('tool_copy');
    } else if (txt.indexOf('export') > -1 || txt.indexOf('download') > -1) {
      track('tool_export');
    }
  }, { passive: true });
})();
</script>
	<?php
}, 21 );
