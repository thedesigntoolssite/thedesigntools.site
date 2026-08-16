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
		'color-wheel' => array(
			'title' => 'Colour Wheel & Palette Generator',
			'h1'    => 'Colour wheel and palette generator',
			'desc'  => 'Build harmonious palettes on an interactive colour wheel. Harmony rules, contrast data and copy-ready CSS. Free, browser-based, no signup.',
			'lede'  => 'Pick a base colour, choose a harmony rule, and get a balanced palette with contrast data and copy-ready CSS. Everything runs in your browser.',
			'css' => <<<'TDT_COLOR_WHEEL_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{box-sizing:border-box;margin:0;padding:0}.tdt-app, .tdt-app{height:100%;font-family:var(--font-sans);background:var(--canvas);color:var(--ink);overflow:hidden}.tdt-app{display:flex}.tdt-app ::-webkit-scrollbar{width:6px}.tdt-app ::-webkit-scrollbar-track{background:transparent}.tdt-app ::-webkit-scrollbar-thumb{background:var(--line);border-radius:3px}.tdt-app button{font-family:var(--font-sans)}.tdt-app .theme-toggle{position:fixed;top:var(--s-4);right:var(--s-4);z-index:50;width:36px;height:36px;border-radius:var(--r-sm);background:var(--paper);border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s var(--ease-spring);font-size:16px}.tdt-app .theme-toggle:hover{background:var(--wash);color:var(--ink)}.tdt-app .app{display:flex;width:100%;height:100vh}.tdt-app .sidebar{width:380px;min-width:380px;height:100vh;background:var(--paper);display:flex;flex-direction:column;border-right:1px solid var(--line);overflow-y:auto;z-index:10}.tdt-app .sidebar-header{padding:var(--s-6) var(--s-5) var(--s-4)}.tdt-app .sidebar-header h1{font-family:var(--font-display);font-size:var(--fs-xl);font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-1)}.tdt-app .sidebar-header p{font-size:var(--fs-sm);color:var(--sub);line-height:var(--lh-body)}.tdt-app .main-panel{flex:1;height:100vh;display:flex;flex-direction:column;position:relative;overflow:hidden}.tdt-app .tabs{display:flex;gap:0;border-bottom:1px solid var(--line);padding:0 var(--s-5);overflow-x:auto;flex-shrink:0}.tdt-app .tab{padding:var(--s-3) var(--s-3);font-size:var(--fs-sm);font-weight:var(--fw-medium);color:var(--faint);cursor:pointer;border-bottom:2px solid transparent;transition:all .2s var(--ease-spring);display:flex;align-items:center;gap:6px;white-space:nowrap;user-select:none}.tdt-app .tab:hover{color:var(--ink-2)}.tdt-app .tab.active{color:var(--ink);border-bottom-color:var(--accent)}.tdt-app .tab svg{width:16px;height:16px}.tdt-app .wheel-panel{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:var(--s-5);position:relative}.tdt-app .wheel-container{position:relative;width:320px;height:320px}.tdt-app .wheel-container svg{width:100%;height:100%;cursor:crosshair}.tdt-app .wheel-center{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:60px;height:60px;border-radius:50%;background:var(--paper);border:3px solid var(--line);display:flex;align-items:center;justify-content:center;font-size:var(--fs-xs);font-weight:var(--fw-bold);font-family:var(--font-mono);color:var(--ink);z-index:5;pointer-events:none;box-shadow:0 2px 12px rgba(0,0,0,.15)}.tdt-app .wheel-node{cursor:grab;transition:filter .15s}.tdt-app .wheel-node:hover{filter:brightness(1.15)}.tdt-app .wheel-node:active{cursor:grabbing}.tdt-app .harmony-bar{display:flex;gap:var(--s-2);padding:var(--s-4) var(--s-5);border-top:1px solid var(--line);flex-wrap:wrap;flex-shrink:0}.tdt-app .harmony-btn{padding:6px var(--s-3);border-radius:var(--r);font-size:var(--fs-xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2);user-select:none}.tdt-app .harmony-btn:hover{border-color:var(--faint);color:var(--ink)}.tdt-app .harmony-btn.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .palette-strip{display:flex;height:80px;border-top:1px solid var(--line);flex-shrink:0}.tdt-app .palette-strip .strip-color{flex:1;cursor:pointer;position:relative;transition:flex .2s var(--ease-spring);display:flex;align-items:flex-end;justify-content:center;padding-bottom:6px}.tdt-app .palette-strip .strip-color:hover{flex:1.3}.tdt-app .palette-strip .strip-label{font-size:10px;font-weight:var(--fw-bold);font-family:var(--font-mono);text-shadow:0 1px 3px rgba(0,0,0,.5);pointer-events:none}.tdt-app .panel-section{padding:var(--s-4) var(--s-5);border-bottom:1px solid var(--line)}.tdt-app .panel-label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi)}.tdt-app .color-values{display:flex;flex-direction:column;gap:var(--s-2)}.tdt-app .color-row{display:flex;align-items:center;gap:var(--s-2);background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-2) var(--s-3);font-size:var(--fs-xs)}.tdt-app .color-row .label{font-weight:var(--fw-semi);color:var(--faint);width:32px;flex-shrink:0;text-transform:uppercase;font-size:10px;letter-spacing:var(--ls-caps)}.tdt-app .color-row .value{flex:1;font-family:var(--font-mono);color:var(--ink);cursor:pointer;word-break:break-all}.tdt-app .color-row .value:hover{color:var(--accent)}.tdt-app .color-row .copy-btn{width:28px;height:28px;border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--faint);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.15s;flex-shrink:0;font-size:12px}.tdt-app .color-row .copy-btn:hover{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .slider-group{margin-bottom:var(--s-3)}.tdt-app .slider-group label{display:flex;justify-content:space-between;font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:6px;font-weight:var(--fw-semi)}.tdt-app .slider-group input[type=range]{width:100%;-webkit-appearance:none;height:6px;border-radius:3px;background:var(--line);outline:none}.tdt-app .slider-group input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:18px;height:18px;border-radius:50%;background:var(--accent);cursor:pointer;border:3px solid var(--paper);box-shadow:0 1px 4px rgba(0,0,0,.2)}.tdt-app .contrast-grid{display:grid;gap:2px;margin-top:var(--s-2)}.tdt-app .contrast-cell{aspect-ratio:1;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:var(--fw-bold);font-family:var(--font-mono)}.tdt-app .cb-row{display:flex;gap:var(--s-2);flex-wrap:wrap}.tdt-app .cb-chip{padding:4px 10px;border-radius:var(--r);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2)}.tdt-app .cb-chip:hover{border-color:var(--faint)}.tdt-app .cb-chip.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .preview-section{padding:var(--s-4) var(--s-5);border-bottom:1px solid var(--line)}.tdt-app .preview-card{border-radius:var(--r);overflow:hidden;border:1px solid var(--line);margin-top:var(--s-2)}.tdt-app .preview-hero{padding:var(--s-6) var(--s-5);text-align:center}.tdt-app .preview-hero h3{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-2)}.tdt-app .preview-hero p{font-size:var(--fs-sm);opacity:.8}.tdt-app .preview-btn{display:inline-block;padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);font-size:var(--fs-sm);font-weight:var(--fw-semi);margin-top:var(--s-3);border:none;cursor:pointer}.tdt-app .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}.tdt-app .modal-overlay.show{display:flex}.tdt-app .modal{background:var(--paper);border-radius:var(--r-lg);padding:var(--s-7);max-width:560px;width:90%;max-height:85vh;overflow-y:auto;position:relative}.tdt-app .modal h2{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-5);letter-spacing:var(--ls-heading)}.tdt-app .modal-close{position:absolute;top:var(--s-4);right:var(--s-4);width:32px;height:32px;border-radius:var(--r-sm);background:var(--wash);border:none;color:var(--ink-2);cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring)}.tdt-app .modal-close:hover{background:var(--line)}.tdt-app .history-row{display:flex;gap:2px;height:28px;border-radius:var(--r-sm);overflow:hidden;cursor:pointer;margin-bottom:var(--s-2);border:1px solid transparent;transition:.15s var(--ease-spring)}.tdt-app .history-row:hover{border-color:var(--accent)}.tdt-app .history-row div{flex:1}.tdt-app .toast{position:fixed;bottom:var(--s-6);left:50%;transform:translateX(-50%) translateY(100px);background:var(--ink);color:var(--paper);padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-sm);z-index:200;transition:all .3s var(--ease-spring);pointer-events:none}.tdt-app .toast.show{transform:translateX(-50%) translateY(0)}.tdt-app .btn-primary{padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);background:var(--accent);color:#fff;border:none;font-size:var(--fs-sm);font-weight:var(--fw-semi);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-primary:hover{background:var(--accent2)}.tdt-app .btn-outline{padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--ink-2);font-size:var(--fs-sm);font-weight:var(--fw-medium);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-outline:hover{background:var(--wash);color:var(--ink)}.tdt-app .tool-btn{height:32px;padding:0 var(--s-3);border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .15s var(--ease-spring);gap:4px;font-size:var(--fs-xs);font-weight:var(--fw-medium);font-family:var(--font-sans)}.tdt-app .tool-btn:hover{background:var(--wash);color:var(--ink)}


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
   overflow:hidden, and inner panels use 100vh. Inside a page with a header,
   a footer and its own scroll, that has to become a bounded box.

   `position:relative; z-index:0` is the important line. The site header is
   sticky at z-index 200 and these tools ship overlays and toasts at 100-200,
   so without a stacking context a tool overlay opens UNDER the site header.
   Making .tdt-app its own context makes every z-index inside it local.
   `contain:layout paint` also makes this the containing block for their
   position:fixed overlays, so those land inside the app rather than over the
   whole viewport.

   Height is fixed rather than min-height so the space is reserved before the
   JS runs, which keeps CLS near zero. */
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
  width:min(100vw - (2 * var(--gutter)), var(--max));
  max-width:none;
  margin-inline:auto;
  margin-block:var(--s-6);
}

/* Their own 100vh panels become 100% of that box. */
.tdt-app .app,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap{ height:100%; max-height:100%; min-height:0; }
.tdt-app .app{ width:100%; }

/* The wheel is the hero control and shipped at a fixed 320px. It scales with
   the viewport instead, and gets genuinely large on a desktop. */
.tdt-app .wheel-container{
  width:clamp(300px, 44vmin, 520px) !important;
  height:clamp(300px, 44vmin, 520px) !important;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The rails were hard 380-400px, which starved the main panel on narrower
   desktops. Fluid, with the same visual weight on a wide screen. */
.tdt-app .sidebar{
  width:clamp(320px, 30%, 420px) !important;
  min-width:0 !important;
}
.tdt-app .main-panel,
.tdt-app .preview-area{ min-width:0; }

/* The gradient tool scrolls its own page rather than filling a viewport, so
   it gets the box's scroll instead of the document's. */
.tdt-app--gradient-generator{ overflow-y:auto; }
.tdt-app--gradient-generator .preview-area{ height:min(40vh, 380px); }

/* Site glass on tool chrome, so it reads as part of the site rather than an
   embedded iframe. Deliberately a handful of chrome surfaces only — never
   repeated across list items, per the rule that keeps backdrop-filter off
   the 473-card grid. */
.tdt-app .sidebar,
.tdt-app .controls-card{
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  border-color:var(--glass-border);
}

@media(max-width:900px){
  .tdt-app{
    height:auto;
    overflow:visible;
    width:auto;
    margin-inline:0;
    border-radius:var(--r-lg);
  }
  .tdt-app .app{ flex-direction:column; height:auto; }
  .tdt-app .app,
  .tdt-app .sidebar,
  .tdt-app .main-panel,
  .tdt-app .wheel-panel,
  .tdt-app .main-wrap{ height:auto; max-height:none; }
  .tdt-app .sidebar{ width:100% !important; }
  .tdt-app .wheel-container{
    width:min(78vw, 340px) !important;
    height:min(78vw, 340px) !important;
  }
  /* 44px is the accessibility floor for touch targets. */
  .tdt-app button,
  .tdt-app .tab{ min-height:44px; }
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
        <div class="color-row"><span class="label">HEX</span><span class="value" id="hexVal" onclick="copyText(this.textContent)">#6c5ce7</span><button class="copy-btn" onclick="copyText(document.getElementById('hexVal').textContent)" title="Copy HEX">&#x2398;</button></div>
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
/* All three tools call navigator.clipboard.writeText(...) with no .catch().
   That API rejects for ordinary reasons — an unfocused document, a
   permissions policy, an insecure context — and without a catch the failure
   is completely silent: no copy, no toast, no console error. */
function tdtCopy(text){
  function legacy(){
    try{
      var ta=document.createElement('textarea');
      ta.value=text; ta.setAttribute('readonly','');
      ta.style.cssText='position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.select(); ta.setSelectionRange(0, ta.value.length);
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
  document.getElementById('hexVal').textContent=hex.toUpperCase();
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
    const{r,g,b}=CM.hexToRgb(s.hex);const{h,sl,l}=CM.hexToHsl(s.hex);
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
  const json=JSON.stringify({colors:state.palette.map((s,i)=>{const{r,g,b}=CM.hexToRgb(s.hex);const{h,sl,l}=CM.hexToHsl(s.hex);return{hex:s.hex,rgb:{r,g,b},hsl:{h,s:sl,l},name:`Color ${i+1}`}})},null,2);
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
TDT_COLOR_WHEEL_JS
,
		),
		'contrast-checker' => array(
			'title' => 'Color Contrast Checker',
			'h1'    => 'Colour contrast checker',
			'desc'  => 'Check any colour pair against WCAG AA and AAA, for normal and large text. Live ratio, pass/fail badges and suggested fixes. Free, no signup.',
			'lede'  => 'Enter a foreground and background colour to get the exact contrast ratio and whether it clears WCAG AA and AAA. Everything runs in your browser.',
			'css' => <<<'TDT_CONTRAST_CHECKER_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{box-sizing:border-box;margin:0;padding:0}.tdt-app, .tdt-app{height:100%;font-family:var(--font-sans);background:var(--canvas);color:var(--ink);overflow:hidden}.tdt-app{display:flex}.tdt-app ::-webkit-scrollbar{width:6px}.tdt-app ::-webkit-scrollbar-track{background:transparent}.tdt-app ::-webkit-scrollbar-thumb{background:var(--line);border-radius:3px}.tdt-app button{font-family:var(--font-sans)}.tdt-app .theme-toggle{position:fixed;top:var(--s-4);right:var(--s-4);z-index:50;width:36px;height:36px;border-radius:var(--r-sm);background:var(--paper);border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s var(--ease-spring);font-size:16px}.tdt-app .theme-toggle:hover{background:var(--wash);color:var(--ink)}.tdt-app .app{display:flex;width:100%;height:100vh}.tdt-app .sidebar{width:400px;min-width:400px;height:100vh;background:var(--paper);display:flex;flex-direction:column;border-right:1px solid var(--line);overflow-y:auto;z-index:10}.tdt-app .sidebar-header{padding:var(--s-6) var(--s-5) var(--s-4)}.tdt-app .sidebar-header h1{font-family:var(--font-display);font-size:var(--fs-xl);font-weight:var(--fw-bold);line-height:var(--lh-heading);letter-spacing:var(--ls-heading);margin-bottom:var(--s-1)}.tdt-app .sidebar-header p{font-size:var(--fs-sm);color:var(--sub);line-height:var(--lh-body)}.tdt-app .main-panel{flex:1;height:100vh;display:flex;flex-direction:column;position:relative;overflow:hidden}.tdt-app .tabs{display:flex;gap:0;border-bottom:1px solid var(--line);padding:0 var(--s-5);overflow-x:auto;flex-shrink:0}.tdt-app .tab{padding:var(--s-3) var(--s-3);font-size:var(--fs-sm);font-weight:var(--fw-medium);color:var(--faint);cursor:pointer;border-bottom:2px solid transparent;transition:all .2s var(--ease-spring);display:flex;align-items:center;gap:6px;white-space:nowrap;user-select:none}.tdt-app .tab:hover{color:var(--ink-2)}.tdt-app .tab.active{color:var(--ink);border-bottom-color:var(--accent)}.tdt-app .tab svg{width:16px;height:16px}.tdt-app .panel-section{padding:var(--s-4) var(--s-5);border-bottom:1px solid var(--line)}.tdt-app .panel-label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2);font-weight:var(--fw-semi);display:flex;align-items:center;justify-content:space-between}.tdt-app .color-input-group{display:flex;flex-direction:column;gap:var(--s-2)}.tdt-app .color-input-row{display:flex;align-items:center;gap:var(--s-2);background:var(--wash);border:1px solid var(--line);border-radius:var(--r-sm);padding:var(--s-2) var(--s-3);font-size:var(--fs-xs)}.tdt-app .color-input-row .fmt{font-weight:var(--fw-semi);color:var(--faint);width:32px;flex-shrink:0;text-transform:uppercase;font-size:10px;letter-spacing:var(--ls-caps)}.tdt-app .color-input-row input[type=text]{flex:1;background:transparent;border:none;color:var(--ink);font-family:var(--font-mono);font-size:var(--fs-sm);outline:none;min-width:0}.tdt-app .color-input-row input[type=text]::placeholder{color:var(--faint)}.tdt-app .color-preview-box{width:36px;height:36px;border-radius:var(--r-sm);border:2px solid var(--line);cursor:pointer;overflow:hidden;flex-shrink:0}.tdt-app .color-preview-box input[type=color]{width:44px;height:44px;border:none;cursor:pointer;margin:-4px}.tdt-app .swap-btn{width:36px;height:36px;border-radius:var(--r-sm);background:var(--wash);border:1px solid var(--line);color:var(--ink-2);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring);flex-shrink:0}.tdt-app .swap-btn:hover{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .swap-btn svg{width:16px;height:16px}.tdt-app .slider-group{margin-bottom:var(--s-3)}.tdt-app .slider-group label{display:flex;justify-content:space-between;font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:6px;font-weight:var(--fw-semi)}.tdt-app .slider-group input[type=range]{width:100%;-webkit-appearance:none;height:6px;border-radius:3px;background:var(--line);outline:none}.tdt-app .slider-group input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:18px;height:18px;border-radius:50%;background:var(--accent);cursor:pointer;border:3px solid var(--paper);box-shadow:0 1px 4px rgba(0,0,0,.2)}.tdt-app .ratio-display{display:flex;align-items:center;gap:var(--s-4);padding:var(--s-5);background:var(--wash);border-radius:var(--r);margin:var(--s-4) var(--s-5);border:1px solid var(--line)}.tdt-app .ratio-number{font-family:var(--font-display);font-size:42px;font-weight:var(--fw-bold);line-height:1;letter-spacing:-0.03em}.tdt-app .ratio-label{font-size:var(--fs-sm);color:var(--sub);margin-top:2px}.tdt-app .ratio-badges{display:flex;flex-direction:column;gap:var(--s-2);flex:1}.tdt-app .badge-row{display:flex;gap:var(--s-2);align-items:center}.tdt-app .badge{padding:3px 10px;border-radius:var(--r-sm);font-size:var(--fs-2xs);font-weight:var(--fw-bold);text-transform:uppercase;letter-spacing:0.04em}.tdt-app .badge-pass{background:#dcfce7;color:#166534}.tdt-app .badge-fail{background:#fee2e2;color:#991b1b}.tdt-app .badge-label{font-size:var(--fs-2xs);color:var(--faint);min-width:80px}.tdt-app .target-section{padding:var(--s-3) var(--s-5);border-bottom:1px solid var(--line);display:flex;align-items:center;gap:var(--s-3);flex-wrap:wrap}.tdt-app .target-chip{padding:4px 12px;border-radius:var(--r);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2)}.tdt-app .target-chip:hover{border-color:var(--faint)}.tdt-app .target-chip.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .preview-area{flex:1;display:flex;flex-direction:column;overflow:auto;padding:var(--s-5);gap:var(--s-4)}.tdt-app .preview-section{border-radius:var(--r);overflow:hidden;border:1px solid var(--line)}.tdt-app .preview-hero{padding:var(--s-7) var(--s-5);text-align:center}.tdt-app .preview-hero h3{font-family:var(--font-display);font-size:var(--fs-2xl);font-weight:var(--fw-bold);margin-bottom:var(--s-2)}.tdt-app .preview-hero p{font-size:var(--fs-base);opacity:.85;line-height:var(--lh-body);max-width:480px;margin:0 auto}.tdt-app .preview-btn-display{display:inline-block;padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-base);font-weight:var(--fw-semi);margin-top:var(--s-4);border:none;cursor:pointer}.tdt-app .preview-card{padding:var(--s-5)}.tdt-app .preview-card .tag{font-size:var(--fs-2xs);opacity:.6;text-transform:uppercase;letter-spacing:var(--ls-caps);margin-bottom:var(--s-2)}.tdt-app .preview-card h4{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-2)}.tdt-app .preview-card p{font-size:var(--fs-sm);opacity:.8;line-height:var(--lh-body)}.tdt-app .preview-component{padding:var(--s-4) var(--s-5);display:flex;flex-wrap:wrap;gap:var(--s-3);align-items:center}.tdt-app .preview-input{padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);font-size:var(--fs-sm);border:2px solid;outline:none;min-width:160px}.tdt-app .preview-link{font-size:var(--fs-sm);font-weight:var(--fw-semi);text-decoration:underline;text-underline-offset:3px;cursor:pointer}.tdt-app .textsize-row{display:flex;align-items:center;gap:var(--s-3);padding:var(--s-2) var(--s-5);border-bottom:1px solid var(--line)}.tdt-app .textsize-row label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi);white-space:nowrap}.tdt-app .textsize-row span{font-size:var(--fs-xs);color:var(--ink);font-weight:var(--fw-bold);min-width:32px}.tdt-app .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100;display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}.tdt-app .modal-overlay.show{display:flex}.tdt-app .modal{background:var(--paper);border-radius:var(--r-lg);padding:var(--s-7);max-width:640px;width:92%;max-height:85vh;overflow-y:auto;position:relative}.tdt-app .modal h2{font-family:var(--font-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);margin-bottom:var(--s-5);letter-spacing:var(--ls-heading)}.tdt-app .modal-close{position:absolute;top:var(--s-4);right:var(--s-4);width:32px;height:32px;border-radius:var(--r-sm);background:var(--wash);border:none;color:var(--ink-2);cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring)}.tdt-app .modal-close:hover{background:var(--line)}.tdt-app .palette-pair-grid{display:grid;gap:var(--s-2)}.tdt-app .palette-pair{display:flex;align-items:center;gap:var(--s-3);padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);background:var(--wash);cursor:pointer;transition:.15s}.tdt-app .palette-pair:hover{background:var(--line-2)}.tdt-app .palette-pair .swatch{width:32px;height:32px;border-radius:var(--r-sm);border:1px solid var(--line);flex-shrink:0}.tdt-app .palette-pair .info{flex:1;font-size:var(--fs-xs)}.tdt-app .palette-pair .ratio{font-family:var(--font-mono);font-weight:var(--fw-bold);font-size:var(--fs-sm)}.tdt-app .cb-row{display:flex;gap:var(--s-2);flex-wrap:wrap}.tdt-app .cb-chip{padding:4px 10px;border-radius:var(--r);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2)}.tdt-app .cb-chip:hover{border-color:var(--faint)}.tdt-app .cb-chip.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .history-row{display:flex;gap:var(--s-2);height:32px;border-radius:var(--r-sm);overflow:hidden;cursor:pointer;margin-bottom:var(--s-2);border:1px solid transparent;transition:.15s var(--ease-spring);align-items:center}.tdt-app .history-row:hover{border-color:var(--accent)}.tdt-app .history-swatch{width:24px;height:100%;border-radius:4px;flex-shrink:0}.tdt-app .history-ratio{font-size:var(--fs-2xs);color:var(--faint);font-family:var(--font-mono);margin-left:auto}.tdt-app .toast{position:fixed;bottom:var(--s-6);left:50%;transform:translateX(-50%) translateY(100px);background:var(--ink);color:var(--paper);padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-sm);z-index:200;transition:all .3s var(--ease-spring);pointer-events:none}.tdt-app .toast.show{transform:translateX(-50%) translateY(0)}.tdt-app .btn-primary{padding:var(--s-2) var(--s-4);border-radius:var(--r-sm);background:var(--accent);color:#fff;border:none;font-size:var(--fs-sm);font-weight:var(--fw-semi);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-primary:hover{background:var(--accent2)}.tdt-app .btn-outline{padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);background:transparent;border:1px solid var(--line);color:var(--ink-2);font-size:var(--fs-sm);font-weight:var(--fw-medium);cursor:pointer;transition:all .15s var(--ease-spring);display:flex;align-items:center;gap:6px;font-family:var(--font-sans)}.tdt-app .btn-outline:hover{background:var(--wash);color:var(--ink)}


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
   overflow:hidden, and inner panels use 100vh. Inside a page with a header,
   a footer and its own scroll, that has to become a bounded box.

   `position:relative; z-index:0` is the important line. The site header is
   sticky at z-index 200 and these tools ship overlays and toasts at 100-200,
   so without a stacking context a tool overlay opens UNDER the site header.
   Making .tdt-app its own context makes every z-index inside it local.
   `contain:layout paint` also makes this the containing block for their
   position:fixed overlays, so those land inside the app rather than over the
   whole viewport.

   Height is fixed rather than min-height so the space is reserved before the
   JS runs, which keeps CLS near zero. */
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
  width:min(100vw - (2 * var(--gutter)), var(--max));
  max-width:none;
  margin-inline:auto;
  margin-block:var(--s-6);
}

/* Their own 100vh panels become 100% of that box. */
.tdt-app .app,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap{ height:100%; max-height:100%; min-height:0; }
.tdt-app .app{ width:100%; }

/* The wheel is the hero control and shipped at a fixed 320px. It scales with
   the viewport instead, and gets genuinely large on a desktop. */
.tdt-app .wheel-container{
  width:clamp(300px, 44vmin, 520px) !important;
  height:clamp(300px, 44vmin, 520px) !important;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The rails were hard 380-400px, which starved the main panel on narrower
   desktops. Fluid, with the same visual weight on a wide screen. */
.tdt-app .sidebar{
  width:clamp(320px, 30%, 420px) !important;
  min-width:0 !important;
}
.tdt-app .main-panel,
.tdt-app .preview-area{ min-width:0; }

/* The gradient tool scrolls its own page rather than filling a viewport, so
   it gets the box's scroll instead of the document's. */
.tdt-app--gradient-generator{ overflow-y:auto; }
.tdt-app--gradient-generator .preview-area{ height:min(40vh, 380px); }

/* Site glass on tool chrome, so it reads as part of the site rather than an
   embedded iframe. Deliberately a handful of chrome surfaces only — never
   repeated across list items, per the rule that keeps backdrop-filter off
   the 473-card grid. */
.tdt-app .sidebar,
.tdt-app .controls-card{
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  border-color:var(--glass-border);
}

@media(max-width:900px){
  .tdt-app{
    height:auto;
    overflow:visible;
    width:auto;
    margin-inline:0;
    border-radius:var(--r-lg);
  }
  .tdt-app .app{ flex-direction:column; height:auto; }
  .tdt-app .app,
  .tdt-app .sidebar,
  .tdt-app .main-panel,
  .tdt-app .wheel-panel,
  .tdt-app .main-wrap{ height:auto; max-height:none; }
  .tdt-app .sidebar{ width:100% !important; }
  .tdt-app .wheel-container{
    width:min(78vw, 340px) !important;
    height:min(78vw, 340px) !important;
  }
  /* 44px is the accessibility floor for touch targets. */
  .tdt-app button,
  .tdt-app .tab{ min-height:44px; }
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
/* All three tools call navigator.clipboard.writeText(...) with no .catch().
   That API rejects for ordinary reasons — an unfocused document, a
   permissions policy, an insecure context — and without a catch the failure
   is completely silent: no copy, no toast, no console error. */
function tdtCopy(text){
  function legacy(){
    try{
      var ta=document.createElement('textarea');
      ta.value=text; ta.setAttribute('readonly','');
      ta.style.cssText='position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.select(); ta.setSelectionRange(0, ta.value.length);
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
document.getElementById('fgHex').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;if(/^#[0-9a-fA-F]{6}$/.test(v)){state.fg=v;const{h,s,l}=CM.hexToHsl(v);state.fgH=h;state.fgS=s;state.fgL=l;addToHistory();updateAll()}});
document.getElementById('bgHex').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;if(/^#[0-9a-fA-F]{6}$/.test(v)){state.bg=v;const{h,s,l}=CM.hexToHsl(v);state.bgH=h;state.bgS=s;state.bgL=l;addToHistory();updateAll()}});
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
TDT_CONTRAST_CHECKER_JS
,
		),
		'gradient-generator' => array(
			'title' => 'CSS Gradient Generator',
			'h1'    => 'CSS gradient generator',
			'desc'  => 'Build linear, radial and conic CSS gradients visually and copy the code. Multiple stops, live preview, no signup.',
			'lede'  => 'Build a gradient visually, adjust the stops and angle, and copy production-ready CSS. Everything runs in your browser.',
			'css' => <<<'TDT_GRADIENT_GENERATOR_CSS'
.tdt-app *, .tdt-app *::before, .tdt-app *::after{box-sizing:border-box;margin:0;padding:0}.tdt-app, .tdt-app{min-height:100vh;font-family:var(--font-sans);background:var(--canvas);color:var(--ink)}.tdt-app{display:flex;flex-direction:column}.tdt-app .theme-toggle{position:fixed;top:var(--s-4);right:var(--s-4);z-index:50;width:36px;height:36px;border-radius:var(--r-sm);background:var(--paper);border:1px solid var(--line);color:var(--ink-2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s var(--ease-spring);font-size:16px}.tdt-app .theme-toggle:hover{background:var(--wash);color:var(--ink)}.tdt-app .preview-area{width:100%;height:40vh;min-height:240px;position:relative;transition:background .3s var(--ease-spring);overflow:hidden}.tdt-app .preview-area .grain-overlay{position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:1;opacity:var(--grain-opacity,0.15);mix-blend-mode:overlay}.tdt-app .preview-overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;z-index:2}.tdt-app .preview-text{font-family:var(--font-display);font-size:var(--fs-2xl);font-weight:var(--fw-bold);color:#fff;text-shadow:0 2px 12px rgba(0,0,0,.3);opacity:0;transition:opacity .3s}.tdt-app .preview-text.show{opacity:1}.tdt-app .main-wrap{flex:1;max-width:1200px;width:100%;margin:0 auto;padding:0 var(--s-5) var(--s-8)}.tdt-app .controls-card{background:var(--paper);border-radius:var(--r-lg);box-shadow:0 4px 24px rgba(0,0,0,.06);padding:var(--s-6);margin-top:-40px;position:relative;z-index:2}.tdt-app .tab-bar{display:flex;gap:0;border-bottom:1px solid var(--line);margin-bottom:var(--s-5);overflow-x:auto}.tdt-app .tab-btn{padding:var(--s-3) var(--s-4);font-size:var(--fs-sm);font-weight:var(--fw-medium);color:var(--faint);cursor:pointer;border-bottom:2px solid transparent;transition:all .2s var(--ease-spring);white-space:nowrap;background:none;border-top:none;border-left:none;border-right:none;font-family:var(--font-sans)}.tdt-app .tab-btn:hover{color:var(--ink-2)}.tdt-app .tab-btn.active{color:var(--ink);border-bottom-color:var(--accent)}.tdt-app .tab-content{display:none}.tdt-app .tab-content.active{display:block}.tdt-app .stops-bar-wrap{position:relative;height:48px;margin-bottom:var(--s-3)}.tdt-app .stops-bar{width:100%;height:24px;border-radius:12px;position:relative;cursor:pointer;border:2px solid var(--line);overflow:visible}.tdt-app .stops-bar-gradient{position:absolute;inset:0;border-radius:var(--r-sm)}.tdt-app .stop-handle{position:absolute;top:50%;width:22px;height:30px;border-radius:var(--r-sm);border:2.5px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.3);transform:translate(-50%,-50%);cursor:grab;z-index:5;transition:box-shadow .15s var(--ease-spring)}.tdt-app .stop-handle:hover{box-shadow:0 2px 12px rgba(0,0,0,.5)}.tdt-app .stop-handle.active{box-shadow:0 0 0 3px var(--accent),0 2px 12px rgba(0,0,0,.3)}.tdt-app .type-toggle{display:flex;border:1.5px solid var(--line);border-radius:var(--r-sm);overflow:hidden}.tdt-app .type-btn{padding:var(--s-2) var(--s-4);font-size:var(--fs-sm);font-weight:var(--fw-semi);border:none;background:var(--paper);cursor:pointer;transition:.15s var(--ease-spring);color:var(--ink-2);font-family:var(--font-sans)}.tdt-app .type-btn.active{background:var(--ink);color:var(--paper)}.tdt-app .type-btn:hover:not(.active){background:var(--wash)}.tdt-app .angle-section{display:flex;align-items:center;gap:var(--s-3)}.tdt-app .angle-dial{width:48px;height:48px;border-radius:50%;background:conic-gradient(from 0deg,var(--line),var(--line-2),var(--line),var(--line-2),var(--line));position:relative;cursor:pointer;border:2px solid var(--line)}.tdt-app .angle-dial::after{content:'';position:absolute;top:50%;left:50%;width:2px;height:20px;background:var(--ink);transform-origin:bottom center;transform:translate(-50%,-100%) rotate(var(--angle,90deg));border-radius:1px}.tdt-app .angle-input{width:56px;padding:6px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-sm);font-family:var(--font-mono);text-align:center;outline:none}.tdt-app .angle-input:focus{border-color:var(--accent)}.tdt-app .stops-list{display:flex;flex-direction:column;gap:var(--s-2);max-height:200px;overflow-y:auto}.tdt-app .stop-row{display:flex;align-items:center;gap:var(--s-2);padding:var(--s-2) var(--s-3);border-radius:var(--r-sm);border:1.5px solid var(--line);transition:.15s var(--ease-spring);cursor:pointer}.tdt-app .stop-row:hover{border-color:var(--faint)}.tdt-app .stop-row.active{border-color:var(--accent);background:var(--wash)}.tdt-app .stop-color-dot{width:28px;height:28px;border-radius:50%;border:2px solid var(--line);flex-shrink:0;position:relative;overflow:hidden}.tdt-app .stop-color-dot input[type=color]{position:absolute;inset:-6px;width:calc(100% + 12px);height:calc(100% + 12px);border:none;cursor:pointer}.tdt-app .stop-hex{flex:1;border:none;outline:none;font-size:var(--fs-sm);font-family:var(--font-mono);font-weight:var(--fw-medium);background:transparent;width:80px}.tdt-app .stop-pos{width:48px;padding:4px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-xs);font-family:var(--font-mono);text-align:center;outline:none}.tdt-app .stop-pos:focus{border-color:var(--accent)}.tdt-app .stop-remove{width:24px;height:24px;border-radius:50%;background:transparent;border:none;color:var(--faint);cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;transition:.15s var(--ease-spring)}.tdt-app .stop-remove:hover{background:#fee2e2;color:#dc2626}.tdt-app .add-stop-btn{display:flex;align-items:center;justify-content:center;gap:var(--s-2);padding:var(--s-2);border:1.5px dashed var(--line);border-radius:var(--r-sm);font-size:var(--fs-xs);font-weight:var(--fw-semi);color:var(--faint);cursor:pointer;transition:.15s var(--ease-spring);background:transparent;font-family:var(--font-sans)}.tdt-app .add-stop-btn:hover{border-color:var(--accent);color:var(--accent);background:var(--wash)}.tdt-app .anim-panel{background:var(--wash);border:1px solid var(--line);border-radius:var(--r);padding:var(--s-4);margin-top:var(--s-4)}.tdt-app .anim-row{display:flex;gap:var(--s-3);flex-wrap:wrap;align-items:flex-end}.tdt-app .anim-group{display:flex;flex-direction:column;gap:4px}.tdt-app .anim-group label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi)}.tdt-app .anim-group select, .tdt-app .anim-group input{padding:6px 10px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-sm);font-family:var(--font-sans);background:var(--paper);color:var(--ink);outline:none}.tdt-app .anim-group select:focus, .tdt-app .anim-group input:focus{border-color:var(--accent)}.tdt-app .anim-group input[type=range]{width:120px;padding:0;height:6px;-webkit-appearance:none;background:var(--line);border:none;border-radius:3px}.tdt-app .anim-group input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:16px;height:16px;border-radius:50%;background:var(--accent);cursor:pointer;border:2px solid var(--paper)}.tdt-app .anim-toggle-btn{padding:8px 16px;border-radius:var(--r-sm);font-size:var(--fs-sm);font-weight:var(--fw-semi);cursor:pointer;transition:.15s var(--ease-spring);border:1.5px solid var(--line);background:var(--paper);color:var(--ink-2);font-family:var(--font-sans)}.tdt-app .anim-toggle-btn.active{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .anim-toggle-btn:hover:not(.active){background:var(--wash)}.tdt-app .preset-category{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi);margin-bottom:var(--s-2);margin-top:var(--s-3)}.tdt-app .preset-category:first-child{margin-top:0}.tdt-app .presets-grid{display:flex;gap:var(--s-2);flex-wrap:wrap}.tdt-app .preset-swatch{width:40px;height:40px;border-radius:var(--r-sm);cursor:pointer;border:2px solid transparent;transition:.15s var(--ease-spring);flex-shrink:0}.tdt-app .preset-swatch:hover{transform:scale(1.1);border-color:var(--faint)}.tdt-app .preset-swatch.active{border-color:var(--ink);box-shadow:0 2px 8px rgba(0,0,0,.15)}.tdt-app .random-btn{width:40px;height:40px;border-radius:var(--r-sm);background:var(--wash);border:1.5px solid var(--line);color:var(--ink-2);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.15s var(--ease-spring);font-size:18px}.tdt-app .random-btn:hover{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .picker-section{display:flex;flex-direction:column;gap:4px}.tdt-app .section-label{font-size:var(--fs-2xs);font-weight:var(--fw-bold);text-transform:uppercase;letter-spacing:var(--ls-caps);color:var(--faint);margin-bottom:var(--s-1)}.tdt-app .picker-canvas-wrap{position:relative;width:100%;aspect-ratio:1;border-radius:var(--r-sm);overflow:hidden;cursor:crosshair;border:1px solid var(--line)}.tdt-app .picker-canvas-wrap canvas{width:100%;height:100%;display:block}.tdt-app .picker-cursor{position:absolute;width:18px;height:18px;border-radius:50%;border:2.5px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4);transform:translate(-50%,-50%);pointer-events:none;z-index:2}.tdt-app .hue-slider-wrap{position:relative;height:18px;border-radius:9px;cursor:pointer;overflow:hidden;border:1px solid var(--line)}.tdt-app .hue-slider-wrap canvas{width:100%;height:100%;display:block}.tdt-app .hue-thumb{position:absolute;top:50%;width:10px;height:22px;border-radius:5px;border:2.5px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.3);transform:translate(-50%,-50%);pointer-events:none;z-index:2}.tdt-app .hex-input-wrap{display:flex;align-items:center;border:1.5px solid var(--line);border-radius:var(--r-sm);padding:var(--s-2) var(--s-3);gap:var(--s-2)}.tdt-app .hex-input-wrap:focus-within{border-color:var(--accent)}.tdt-app .hex-input{flex:1;border:none;outline:none;font-size:var(--fs-base);font-family:var(--font-mono);font-weight:var(--fw-bold);letter-spacing:.5px;background:transparent}.tdt-app .rgba-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:var(--s-2)}.tdt-app .rgba-field{display:flex;flex-direction:column;align-items:center;gap:2px}.tdt-app .rgba-field label{font-size:var(--fs-2xs);color:var(--faint);font-weight:var(--fw-semi)}.tdt-app .rgba-field input{width:100%;padding:6px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-sm);font-family:var(--font-mono);text-align:center;outline:none}.tdt-app .rgba-field input:focus{border-color:var(--accent)}.tdt-app .css-output{background:#1e1e2e;border-radius:var(--r-lg);margin-top:var(--s-5);overflow:hidden}.tdt-app .css-header{display:flex;align-items:center;justify-content:space-between;padding:var(--s-4) var(--s-5);border-bottom:1px solid #2e2e3e;flex-wrap:wrap;gap:var(--s-2)}.tdt-app .css-title{font-family:var(--font-display);font-size:var(--fs-sm);font-weight:var(--fw-bold);color:#fff;letter-spacing:var(--ls-caps);text-transform:uppercase}.tdt-app .css-tabs{display:flex;gap:var(--s-1)}.tdt-app .css-tab{padding:4px 12px;border-radius:var(--r-sm);font-size:var(--fs-2xs);font-weight:var(--fw-semi);border:1px solid #444;background:transparent;color:#888;cursor:pointer;transition:.15s;font-family:var(--font-sans)}.tdt-app .css-tab.active{background:var(--accent);border-color:var(--accent);color:#fff}.tdt-app .css-code{padding:var(--s-4) var(--s-5);font-family:var(--font-mono);font-size:var(--fs-sm);line-height:1.8;color:#a6e3a1;overflow-x:auto;max-height:200px;overflow-y:auto;white-space:pre-wrap}.tdt-app .copy-btn{display:flex;align-items:center;justify-content:center;gap:var(--s-2);width:calc(100% - var(--s-5)*2);margin:var(--s-4) var(--s-5) var(--s-5);padding:var(--s-3);border-radius:var(--r-sm);background:var(--paper);border:none;font-size:var(--fs-base);font-weight:var(--fw-bold);color:var(--ink);cursor:pointer;transition:.15s var(--ease-spring);font-family:var(--font-sans)}.tdt-app .copy-btn:hover{background:var(--wash);transform:translateY(-1px)}.tdt-app .copy-btn svg{width:18px;height:18px}.tdt-app .preview-modes{display:flex;gap:var(--s-2);margin-top:var(--s-3);flex-wrap:wrap}.tdt-app .preview-mode-btn{padding:6px 12px;border-radius:var(--r-sm);font-size:var(--fs-xs);font-weight:var(--fw-semi);border:1.5px solid var(--line);background:var(--paper);color:var(--ink-2);cursor:pointer;transition:.15s var(--ease-spring);font-family:var(--font-sans)}.tdt-app .preview-mode-btn.active{background:var(--ink);color:var(--paper);border-color:var(--ink)}.tdt-app .preview-mode-btn:hover:not(.active){background:var(--wash)}.tdt-app .toast{position:fixed;bottom:var(--s-6);left:50%;transform:translateX(-50%) translateY(80px);background:var(--ink);color:var(--paper);padding:var(--s-3) var(--s-5);border-radius:var(--r-sm);font-size:var(--fs-sm);z-index:200;transition:.3s var(--ease-spring);pointer-events:none}.tdt-app .toast.show{transform:translateX(-50%) translateY(0)}.tdt-app .top-grid{display:grid;grid-template-columns:1fr 1fr;gap:var(--s-5);margin-bottom:var(--s-5)}.tdt-app .bottom-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--s-5)}


@keyframes gradientFlow{0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%}}
@keyframes gradientSpin{0%{filter:hue-rotate(0deg)}100%{filter:hue-rotate(360deg)}}
@keyframes gradientPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.05)}}
@keyframes gradientDiag{0%{background-position:0% 0%}50%{background-position:100% 100%}100%{background-position:0% 0%}}
@keyframes gradientRadial{0%{background-size:100% 100%}50%{background-size:150% 150%}100%{background-size:100% 100%}}.tdt-app .anim-flow{background-size:200% 200%!important;animation:gradientFlow var(--anim-speed,3s) ease infinite}.tdt-app .anim-spin{animation:gradientSpin var(--anim-speed,3s) linear infinite}.tdt-app .anim-pulse{animation:gradientPulse var(--anim-speed,3s) ease-in-out infinite}.tdt-app .anim-diag{background-size:200% 200%!important;animation:gradientDiag var(--anim-speed,3s) ease infinite}.tdt-app .anim-radial{animation:gradientRadial var(--anim-speed,3s) ease-in-out infinite}.tdt-app .grain-controls{background:var(--wash);border:1px solid var(--line);border-radius:var(--r);padding:var(--s-4);margin-top:var(--s-4)}.tdt-app .grain-row{display:flex;gap:var(--s-3);flex-wrap:wrap;align-items:flex-end}.tdt-app .grain-group{display:flex;flex-direction:column;gap:4px}.tdt-app .grain-group label{font-size:var(--fs-2xs);color:var(--faint);text-transform:uppercase;letter-spacing:var(--ls-caps);font-weight:var(--fw-semi)}.tdt-app .grain-group select, .tdt-app .grain-group input{padding:6px 10px;border:1.5px solid var(--line);border-radius:var(--r-sm);font-size:var(--fs-sm);font-family:var(--font-sans);background:var(--paper);color:var(--ink);outline:none}.tdt-app .grain-group select:focus, .tdt-app .grain-group input:focus{border-color:var(--accent)}.tdt-app .grain-group input[type=range]{width:120px;padding:0;height:6px;-webkit-appearance:none;background:var(--line);border:none;border-radius:3px}.tdt-app .grain-group input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:16px;height:16px;border-radius:50%;background:var(--accent);cursor:pointer;border:2px solid var(--paper)}.tdt-app .grain-toggle-btn{padding:8px 16px;border-radius:var(--r-sm);font-size:var(--fs-sm);font-weight:var(--fw-semi);cursor:pointer;transition:.15s var(--ease-spring);border:1.5px solid var(--line);background:var(--paper);color:var(--ink-2);font-family:var(--font-sans)}.tdt-app .grain-toggle-btn.active{background:var(--accent);color:#fff;border-color:var(--accent)}.tdt-app .grain-toggle-btn:hover:not(.active){background:var(--wash)}.tdt-app .grain-preview{height:80px;border-radius:var(--r-sm);overflow:hidden;position:relative;margin-top:var(--s-3);border:1px solid var(--line)}


@media(max-width:900px){.tdt-app .preview-area{height:30vh;min-height:180px}.tdt-app .controls-card{padding:var(--s-4);margin-top:-30px;border-radius:var(--r)}.tdt-app .top-grid, .tdt-app .bottom-grid{grid-template-columns:1fr}.tdt-app .picker-canvas-wrap{max-width:250px}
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
   overflow:hidden, and inner panels use 100vh. Inside a page with a header,
   a footer and its own scroll, that has to become a bounded box.

   `position:relative; z-index:0` is the important line. The site header is
   sticky at z-index 200 and these tools ship overlays and toasts at 100-200,
   so without a stacking context a tool overlay opens UNDER the site header.
   Making .tdt-app its own context makes every z-index inside it local.
   `contain:layout paint` also makes this the containing block for their
   position:fixed overlays, so those land inside the app rather than over the
   whole viewport.

   Height is fixed rather than min-height so the space is reserved before the
   JS runs, which keeps CLS near zero. */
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
  width:min(100vw - (2 * var(--gutter)), var(--max));
  max-width:none;
  margin-inline:auto;
  margin-block:var(--s-6);
}

/* Their own 100vh panels become 100% of that box. */
.tdt-app .app,
.tdt-app .sidebar,
.tdt-app .main-panel,
.tdt-app .wheel-panel,
.tdt-app .main-wrap{ height:100%; max-height:100%; min-height:0; }
.tdt-app .app{ width:100%; }

/* The wheel is the hero control and shipped at a fixed 320px. It scales with
   the viewport instead, and gets genuinely large on a desktop. */
.tdt-app .wheel-container{
  width:clamp(300px, 44vmin, 520px) !important;
  height:clamp(300px, 44vmin, 520px) !important;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The rails were hard 380-400px, which starved the main panel on narrower
   desktops. Fluid, with the same visual weight on a wide screen. */
.tdt-app .sidebar{
  width:clamp(320px, 30%, 420px) !important;
  min-width:0 !important;
}
.tdt-app .main-panel,
.tdt-app .preview-area{ min-width:0; }

/* The gradient tool scrolls its own page rather than filling a viewport, so
   it gets the box's scroll instead of the document's. */
.tdt-app--gradient-generator{ overflow-y:auto; }
.tdt-app--gradient-generator .preview-area{ height:min(40vh, 380px); }

/* Site glass on tool chrome, so it reads as part of the site rather than an
   embedded iframe. Deliberately a handful of chrome surfaces only — never
   repeated across list items, per the rule that keeps backdrop-filter off
   the 473-card grid. */
.tdt-app .sidebar,
.tdt-app .controls-card{
  background:var(--glass-fill);
  -webkit-backdrop-filter:var(--glass-blur);
  backdrop-filter:var(--glass-blur);
  border-color:var(--glass-border);
}

@media(max-width:900px){
  .tdt-app{
    height:auto;
    overflow:visible;
    width:auto;
    margin-inline:0;
    border-radius:var(--r-lg);
  }
  .tdt-app .app{ flex-direction:column; height:auto; }
  .tdt-app .app,
  .tdt-app .sidebar,
  .tdt-app .main-panel,
  .tdt-app .wheel-panel,
  .tdt-app .main-wrap{ height:auto; max-height:none; }
  .tdt-app .sidebar{ width:100% !important; }
  .tdt-app .wheel-container{
    width:min(78vw, 340px) !important;
    height:min(78vw, 340px) !important;
  }
  /* 44px is the accessibility floor for touch targets. */
  .tdt-app button,
  .tdt-app .tab{ min-height:44px; }
}
TDT_GRADIENT_GENERATOR_CSS
,
			'html' => <<<'TDT_GRADIENT_GENERATOR_HTML'
<div class="preview-area" id="previewArea">
  <canvas class="grain-overlay" id="grainCanvas"></canvas>
  <div class="preview-overlay"><span class="preview-text" id="previewText">Gradient Preview</span></div>
</div>
<div class="main-wrap">
  <div class="controls-card">
    <div class="tab-bar">
      <button class="tab-btn active" data-tab="editor">Editor</button>
      <button class="tab-btn" data-tab="animation">Animation</button>
      <button class="tab-btn" data-tab="grain">Grain</button>
      <button class="tab-btn" data-tab="presets">Presets</button>
      <button class="tab-btn" data-tab="preview">Preview</button>
    </div>

    <!-- Editor Tab -->
    <div class="tab-content active" id="tab-editor">
      <div class="top-grid">
        <div>
          <div class="stops-bar-wrap"><div class="stops-bar" id="stopsBar"><div class="stops-bar-gradient" id="stopsBarGradient"></div></div><div id="stopHandles"></div></div>
          <div style="display:flex;gap:var(--s-3);align-items:center;flex-wrap:wrap">
            <div class="type-toggle"><button class="type-btn active" data-type="linear">Linear</button><button class="type-btn" data-type="radial">Radial</button><button class="type-btn" data-type="conic">Conic</button></div>
            <div class="angle-section"><input type="number" class="angle-input" id="angleInput" min="0" max="360" value="90"><div class="angle-dial" id="angleDial"></div></div>
          </div>
          <div class="stops-list" id="stopsList"></div>
          <button class="add-stop-btn" onclick="addStop()">+ Add Color Stop <span style="opacity:.6;font-size:10px">(${stops.length}/15)</span></button>
        </div>
        <div class="picker-section">
          <div class="section-label">Color Picker</div>
          <div class="picker-canvas-wrap" id="pickerWrap"><canvas id="pickerCanvas"></canvas><div class="picker-cursor" id="pickerCursor"></div></div>
          <div style="height:var(--s-2)"></div>
          <div class="hue-slider-wrap" id="hueSliderWrap"><canvas id="hueCanvas"></canvas><div class="hue-thumb" id="hueThumb"></div></div>
          <div style="height:var(--s-3)"></div>
          <div class="hex-input-wrap"><span style="font-size:var(--fs-sm);color:var(--faint);font-weight:var(--fw-semi)">HEX</span><input type="text" class="hex-input" id="hexInput" value="#630E33" maxlength="9" spellcheck="false"></div>
          <div style="height:var(--s-3)"></div>
          <div class="section-label">RGBA</div>
          <div class="rgba-grid">
            <div class="rgba-field"><label>R</label><input type="number" id="rInput" min="0" max="255" value="99"></div>
            <div class="rgba-field"><label>G</label><input type="number" id="gInput" min="0" max="255" value="14"></div>
            <div class="rgba-field"><label>B</label><input type="number" id="bInput" min="0" max="255" value="51"></div>
            <div class="rgba-field"><label>A</label><input type="number" id="aInput" min="0" max="100" value="100"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Animation Tab -->
    <div class="tab-content" id="tab-animation">
      <div class="anim-panel">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--s-3)">
          <span class="section-label" style="margin:0">Animation Controls</span>
          <button class="anim-toggle-btn" id="animToggle" onclick="toggleAnimation()">Enable Animation</button>
        </div>
        <div class="anim-row">
          <div class="anim-group">
            <label>Animation Type</label>
            <select id="animType" onchange="updateAnimation()">
              <option value="flow">Flow (background-position)</option>
              <option value="spin">Hue Rotate</option>
              <option value="pulse">Pulse (scale)</option>
              <option value="diag">Diagonal Flow</option>
              <option value="radial">Radial Pulse</option>
            </select>
          </div>
          <div class="anim-group">
            <label>Speed</label>
            <input type="range" id="animSpeed" min="1" max="20" value="3" oninput="updateAnimSpeed()">
          </div>
          <div class="anim-group">
            <label>Duration: <span id="speedVal">3</span>s</label>
          </div>
          <div class="anim-group">
            <label>Easing</label>
            <select id="animEasing" onchange="updateAnimation()">
              <option value="ease">Ease</option>
              <option value="linear">Linear</option>
              <option value="ease-in">Ease In</option>
              <option value="ease-out">Ease Out</option>
              <option value="ease-in-out">Ease In Out</option>
              <option value="cubic-bezier(.16,1,.3,1)">Spring</option>
            </select>
          </div>
          <div class="anim-group">
            <label>Direction</label>
            <select id="animDirection" onchange="updateAnimation()">
              <option value="normal">Normal</option>
              <option value="reverse">Reverse</option>
              <option value="alternate">Alternate</option>
              <option value="alternate-reverse">Alt Reverse</option>
            </select>
          </div>
        </div>
        <div style="margin-top:var(--s-3);padding:var(--s-3);background:var(--paper);border-radius:var(--r-sm);border:1px solid var(--line)">
          <div class="section-label" style="margin-bottom:var(--s-2)">Animation Preview</div>
          <div style="height:80px;border-radius:var(--r-sm);overflow:hidden" id="animPreviewBox"></div>
        </div>
      </div>
    </div>

    <!-- Grain Tab -->
    <div class="tab-content" id="tab-grain">
      <div class="grain-controls">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--s-3)">
          <span class="section-label" style="margin:0">Film Grain / Noise Overlay</span>
          <button class="grain-toggle-btn" id="grainToggle" onclick="toggleGrain()">Enable Grain</button>
        </div>
        <div class="grain-row">
          <div class="grain-group">
            <label>Grain Type</label>
            <select id="grainType" onchange="updateGrain()">
              <option value="noise">Film Noise</option>
              <option value="static">Static</option>
              <option value="dots">Halftone Dots</option>
              <option value="lines">Scan Lines</option>
              <option value="paper">Paper Texture</option>
            </select>
          </div>
          <div class="grain-group">
            <label>Intensity</label>
            <input type="range" id="grainIntensity" min="1" max="100" value="20" oninput="updateGrain()">
          </div>
          <div class="grain-group">
            <label>Size</label>
            <input type="range" id="grainSize" min="1" max="10" value="3" oninput="updateGrain()">
          </div>
          <div class="grain-group">
            <label>Speed</label>
            <input type="range" id="grainSpeed" min="0" max="10" value="5" oninput="updateGrain()">
          </div>
          <div class="grain-group">
            <label>Blend Mode</label>
            <select id="grainBlend" onchange="updateGrain()">
              <option value="overlay">Overlay</option>
              <option value="multiply">Multiply</option>
              <option value="screen">Screen</option>
              <option value="soft-light">Soft Light</option>
              <option value="hard-light">Hard Light</option>
              <option value="color-dodge">Color Dodge</option>
            </select>
          </div>
        </div>
        <div style="display:flex;gap:var(--s-3);margin-top:var(--s-3)">
          <div class="grain-group">
            <label>Opacity: <span id="grainOpacityVal">20</span>%</label>
            <input type="range" id="grainOpacity" min="0" max="100" value="20" oninput="updateGrain()">
          </div>
          <div class="grain-group">
            <label>Animate Grain</label>
            <select id="grainAnimate" onchange="updateGrain()">
              <option value="off">Off</option>
              <option value="slow">Slow</option>
              <option value="medium" selected>Medium</option>
              <option value="fast">Fast</option>
            </select>
          </div>
        </div>
        <div style="margin-top:var(--s-3);padding:var(--s-3);background:var(--paper);border-radius:var(--r-sm);border:1px solid var(--line)">
          <div class="section-label" style="margin-bottom:var(--s-2)">Grain Preview</div>
          <div class="grain-preview" id="grainPreview"></div>
        </div>
      </div>
    </div>

    <!-- Presets Tab -->
    <div class="tab-content" id="tab-presets">
      <div id="presetsContainer"></div>
    </div>

    <!-- Preview Tab -->
    <div class="tab-content" id="tab-preview">
      <div class="section-label">Preview Mode</div>
      <div class="preview-modes">
        <button class="preview-mode-btn active" data-mode="full">Full Background</button>
        <button class="preview-mode-btn" data-mode="text">Gradient Text</button>
        <button class="preview-mode-btn" data-mode="card">Card</button>
        <button class="preview-mode-btn" data-mode="button">Button</button>
        <button class="preview-mode-btn" data-mode="border">Gradient Border</button>
      </div>
      <div style="margin-top:var(--s-4);min-height:200px;border-radius:var(--r);overflow:hidden;border:1px solid var(--line)" id="previewModeBox"></div>
    </div>
  </div>

  <!-- CSS Output -->
  <div class="css-output">
    <div class="css-header">
      <span class="css-title">CSS Output</span>
      <div class="css-tabs">
        <button class="css-tab active" onclick="setCSSTab('css',this)">CSS</button>
        <button class="css-tab" onclick="setCSSTab('vars',this)">CSS Vars</button>
        <button class="css-tab" onclick="setCSSTab('tailwind',this)">Tailwind</button>
        <button class="css-tab" onclick="setCSSTab('scss',this)">SCSS</button>
        <button class="css-tab" onclick="setCSSTab('animation',this)">Animation</button>
      </div>
    </div>
    <div class="css-code" id="cssCode"></div>
    <button class="copy-btn" onclick="copyOutput()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>Copy to clipboard</button>
  </div>
</div>
<div class="toast" id="toast"></div>
TDT_GRADIENT_GENERATOR_HTML
,
			'js' => <<<'TDT_GRADIENT_GENERATOR_JS'
/* All three tools call navigator.clipboard.writeText(...) with no .catch().
   That API rejects for ordinary reasons — an unfocused document, a
   permissions policy, an insecure context — and without a catch the failure
   is completely silent: no copy, no toast, no console error. */
function tdtCopy(text){
  function legacy(){
    try{
      var ta=document.createElement('textarea');
      ta.value=text; ta.setAttribute('readonly','');
      ta.style.cssText='position:fixed;top:0;left:-9999px;opacity:0';
      document.body.appendChild(ta);
      ta.select(); ta.setSelectionRange(0, ta.value.length);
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
  a.href=href; a.download=filename; a.rel='noopener';
  a.style.display='none';
  document.body.appendChild(a);
  a.click();
  setTimeout(function(){ if(a.parentNode){ a.parentNode.removeChild(a); } }, 0);
}


const html=document.documentElement;

const C={hexToRgb(h){h=h.replace('#','');if(h.length===3)h=h[0]+h[0]+h[1]+h[1]+h[2]+h[2];const n=parseInt(h,16);return[(n>>16)&255,(n>>8)&255,n&255]},rgbToHex(r,g,b){return'#'+[r,g,b].map(x=>Math.max(0,Math.min(255,Math.round(x))).toString(16).padStart(2,'0')).join('')},rgbToHsl(r,g,b){r/=255;g/=255;b/=255;const max=Math.max(r,g,b),min=Math.min(r,g,b);let h,s,l=(max+min)/2;if(max===min){h=s=0}else{const d=max-min;s=l>.5?d/(2-max-min):d/(max+min);switch(max){case r:h=((g-b)/d+(g<b?6:0))/6;break;case g:h=((b-r)/d+2)/6;break;case b:h=((r-g)/d+4)/6;break}}return[h*360,s*100,l*100]},hslToRgb(h,s,l){h/=360;s/=100;l/=100;let r,g,b;if(s===0){r=g=b=l}else{const q=l<.5?l*(1+s):l+s-l*s,p=2*l-q;const hue=(p,q,t)=>{if(t<0)t++;if(t>1)t--;if(t<1/6)return p+(q-p)*6*t;if(t<.5)return q;if(t<2/3)return p+(q-p)*(2/3-t)*6;return p};r=hue(p,q,h+1/3);g=hue(p,q,h);b=hue(p,q,h-1/3)}return[Math.round(r*255),Math.round(g*255),Math.round(b*255)]},hslToHex(h,s,l){const[r,g,b]=this.hslToRgb(h,s,l);return this.rgbToHex(r,g,b)},hexToHsl(hex){const[r,g,b]=this.hexToRgb(hex);return this.rgbToHsl(r,g,b)}};

let stops=[{color:'#630E33',pos:0},{color:'#94BBE9',pos:100}],activeStop=0,gradType='linear',angle=90,pickerHue=330,pickerSat=82,pickerLit=27,pickerAlpha=100,currentCSS='css',animEnabled=false;
const presetCategories={
  Sunset:[['#f5576c','#ff6a00'],['#fa709a','#fee140'],['#ff9a9e','#fecfef'],['#f093fb','#f5576c'],['#ffecd2','#fcb69f'],['#ff6a00','#ee0979'],['#f7971e','#ffd200']],
  Ocean:[['#667eea','#764ba2'],['#4facfe','#00f2fe'],['#43e97b','#38f9d7'],['#00cdac','#8ddad5'],['#0093E9','#80D0C7'],['#065A82','#4FC3F7'],['#00416A','#4BA3C7']],
  Neon:[['#00f260','#0575e6'],['#fc5c7d','#6a82fb'],['#11998e','#38ef7d'],['#ee0979','#ff6a00'],['#f7971e','#ffd200'],['#00F260','#0575E6'],['#D946EF','#8B5CF6']],
  Pastel:[['#e0c3fc','#8ec5fc'],['#f5f7fa','#c3cfe2'],['#fdfcfb','#e2d1c3'],['#ffecd2','#fcb69f'],['#a1c4fd','#c2e9fb'],['#fbc2eb','#a6c1ee'],['#fdcbf1','#e6dee9']],
  Dark:[['#0f0c29','#302b63','#24243e'],['#1a1a2e','#16213e','#0f3460'],['#000000','#434343'],['#141E30','#243B55'],['#0C0C1D','#1A1A2E'],['#1B1B2F','#162447','#1F4068'],['#0D0D0D','#1A1A2E']],
  Vivid:[['#f093fb','#f5576c'],['#4facfe','#00f2fe'],['#fa709a','#fee140'],['#a18cd1','#fbc2eb'],['#fad0c4','#ffd1ff'],['#FF3CAC','#784BA0','#2B86C5'],['#00CDAC','#8DDAD5']],
  Cosmic:[['#2C3E50','#FD746C'],['#0F2027','#203A43','#2C5364'],['#141E30','#243B55'],['#1A2980','#26D0CE'],['#4568DC','#B06AB3'],['#0F0C29','#302B63','#24243E'],['#360033','#0b8793']],
  Earth:[['#3C3B3F','#605C3C'],['#56ab2f','#a8e063'],['#134E5E','#71B280'],['#C9D6FF','#E2E2E2'],['#D4A574','#C08552'],['#8B7355','#A0522D','#8B4513'],['#2E8B57','#228B22']],
  Candy:[['#FF6B6B','#FFE66D'],['#A8E6CF','#FFD3B6'],['#FF8C94','#FFDDE1'],['#6C5CE7','#A29BFE'],['#FD79A8','#FDCB6E'],['#E17055','#FDCB6E','#00B894'],['#D63031','#E17055']],
  Retro:[['#F7DC6F','#F39C12'],['#E74C3C','#C0392B'],['#2ECC71','#27AE60'],['#3498DB','#2980B9'],['#9B59B6','#8E44AD'],['#F1C40F','#E67E22','#E74C3C'],['#1ABC9C','#16A085']],
  Sunset2:[['#FF512F','#DD2476'],['#F09819','#EDDE5D'],['#FF416C','#FF4B2B'],['#FC5C7D','#6A82FB'],['#D4A574','#C08552'],['#F2994A','#F2C94C','#EB5757'],['#FF7E5F','#FEB47B']],
  Gradient2:[['#667eea','#764ba2','#f093fb'],['#4facfe','#00f2fe','#43e97b'],['#fa709a','#fee140','#43e97b'],['#a18cd1','#fbc2eb','#fad0c4'],['#ffecd2','#fcb69f','#ff9a9e'],['#4568DC','#B06AB3','#FF6B6B'],['#0F2027','#203A43','#2C5364']]
};

function getCSS(){const sorted=[...stops].sort((a,b)=>a.pos-b.pos);const cs=sorted.map(s=>{const[r,g,b]=C.hexToRgb(s.color);return`rgba(${r}, ${g}, ${b}, 1) ${s.pos}%`}).join(', ');if(gradType==='linear')return`linear-gradient(${angle}deg, ${cs})`;if(gradType==='radial')return`radial-gradient(circle, ${cs})`;return`conic-gradient(from ${angle}deg, ${cs})`}
function getCSSVars(){const sorted=[...stops].sort((a,b)=>a.pos-b.pos);return`:root {\n${sorted.map((s,i)=>`  --gradient-${i+1}: ${s.color};`).join('\n')}\n  --gradient: ${getCSS()};\n}`}
function getAnimationCSS(){const css=getCSS();return`/* Animated Gradient */\n.gradient-animated {\n  background: ${css};\n  background-size: 200% 200%;\n  animation: gradient-${document.getElementById('animType').value} ${document.getElementById('animSpeed').value}s ${document.getElementById('animEasing').value} infinite ${document.getElementById('animDirection').value};\n}\n\n@keyframes gradient-flow {\n  0% { background-position: 0% 50%; }\n  50% { background-position: 100% 50%; }\n  100% { background-position: 0% 50%; }\n}\n\n@keyframes gradient-spin {\n  0% { filter: hue-rotate(0deg); }\n  100% { filter: hue-rotate(360deg); }\n}\n\n@keyframes gradient-pulse {\n  0%, 100% { transform: scale(1); }\n  50% { transform: scale(1.05); }\n}\n\n@keyframes gradient-diag {\n  0% { background-position: 0% 0%; }\n  50% { background-position: 100% 100%; }\n  100% { background-position: 0% 0%; }\n}\n\n@keyframes gradient-radial {\n  0%, 100% { background-size: 100% 100%; }\n  50% { background-size: 150% 150%; }\n}`}
function getTailwind(){return`// tailwind.config.js\nmodule.exports = {\n  theme: {\n    extend: {\n      backgroundImage: {\n        'custom-gradient': '${getCSS()}',\n      }\n    }\n  }\n}`}
function getSCSS(){const sorted=[...stops].sort((a,b)=>a.pos-b.pos);const vars=sorted.map((s,i)=>`$gradient-${i+1}: ${s.color};`).join('\n');return`${vars}\n\n$gradient: ${getCSS()};\n\n// Usage: background: $gradient;`}

function renderAll(){const css=getCSS();document.getElementById('previewArea').style.background=css;document.getElementById('stopsBarGradient').style.background=`linear-gradient(90deg, ${[...stops].sort((a,b)=>a.pos-b.pos).map(s=>s.color+' '+s.pos+'%').join(', ')})`;renderHandles();renderStopsList();renderCSS();updateAngleDial();renderPresets();updateAnimation();renderPreviewMode();if(grainEnabled)updateGrain()}
function renderHandles(){const wrap=document.getElementById('stopHandles');wrap.innerHTML='';stops.forEach((s,i)=>{const h=document.createElement('div');h.className='stop-handle'+(i===activeStop?' active':'');h.style.left=s.pos+'%';h.style.background=s.color;h.style.position='absolute';h.style.top='10px';h.onmousedown=e=>{activeStop=i;startHandleDrag(e,i);renderAll()};h.ontouchstart=e=>{activeStop=i;startHandleDrag(e.touches[0],i);renderAll()};wrap.appendChild(h)})}
let dragHandle=null;
function startHandleDrag(e,i){dragHandle=i;const bar=document.getElementById('stopsBar');function onMove(ev){const rect=bar.getBoundingClientRect();stops[i].pos=Math.max(0,Math.min(100,Math.round(((ev.clientX||ev.pageX)-rect.left)/rect.width*100)));renderAll()}function onUp(){dragHandle=null;document.removeEventListener('mousemove',onMove);document.removeEventListener('mouseup',onUp)}document.addEventListener('mousemove',onMove);document.addEventListener('mouseup',onUp)}
document.getElementById('stopsBar').addEventListener('click',e=>{const rect=e.currentTarget.getBoundingClientRect();const pct=Math.round((e.clientX-rect.left)/rect.width*100);const sorted=[...stops].sort((a,b)=>a.pos-b.pos);let closest=0,minDist=999;sorted.forEach((s,i)=>{const d=Math.abs(s.pos-pct);if(d<minDist){minDist=d;closest=i}});activeStop=stops.indexOf(sorted[closest]);updatePickerFromColor(stops[activeStop].color);renderAll()});
function renderStopsList(){document.getElementById('stopsList').innerHTML=stops.map((s,i)=>`<div class="stop-row${i===activeStop?' active':''}" onclick="selectStop(${i})"><div class="stop-color-dot" style="background:${s.color}"><input type="color" value="${s.color}" onchange="changeStopColor(${i},this.value)"></div><input class="stop-hex" value="${s.color.toUpperCase()}" onchange="changeStopColor(${i},this.value)" spellcheck="false"><input class="stop-pos" type="number" min="0" max="100" value="${s.pos}" onchange="changeStopPos(${i},this.value)">${stops.length>2?`<button class="stop-remove" onclick="event.stopPropagation();removeStop(${i})">&times;</button>`:''}</div>`).join('')}
function selectStop(i){activeStop=i;updatePickerFromColor(stops[i].color);renderAll()}
function changeStopColor(i,v){if(/^#?[0-9a-fA-F]{3,8}$/.test(v)){if(!v.startsWith('#'))v='#'+v;stops[i].color=v;updatePickerFromColor(v);renderAll()}}
function changeStopPos(i,v){stops[i].pos=Math.max(0,Math.min(100,parseInt(v)||0));renderAll()}
function removeStop(i){if(stops.length<=2)return;stops.splice(i,1);if(activeStop>=stops.length)activeStop=stops.length-1;renderAll()}
function addStop(){if(stops.length>=15){showToast('Maximum 15 color stops reached');return}const sorted=[...stops].sort((a,b)=>a.pos-b.pos);let newPos=50;for(let i=0;i<sorted.length-1;i++){newPos=Math.round((sorted[i].pos+sorted[i+1].pos)/2);break}stops.push({color:'#888888',pos:newPos});activeStop=stops.length-1;updatePickerFromColor('#888888');renderAll()}
function renderCSS(){let code;switch(currentCSS){case'vars':code=getCSSVars();break;case'tailwind':code=getTailwind();break;case'scss':code=getSCSS();break;case'animation':code=getAnimationCSS();break;default:code='background: '+getCSS()+';'}document.getElementById('cssCode').textContent=code}
function setCSSTab(tab,el){currentCSS=tab;document.querySelectorAll('.css-tab').forEach(t=>t.classList.remove('active'));el.classList.add('active');renderCSS()}
function copyOutput(){let code;switch(currentCSS){case'vars':code=getCSSVars();break;case'tailwind':code=getTailwind();break;case'scss':code=getSCSS();break;case'animation':code=getAnimationCSS();break;default:code='background: '+getCSS()+';'}tdtCopy(code).then(()=>showToast('Copied to clipboard!'))}
function showToast(m){const t=document.getElementById('toast');t.textContent=m;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2000)}

/* Animation */
function toggleAnimation(){animEnabled=!animEnabled;const btn=document.getElementById('animToggle');btn.classList.toggle('active',animEnabled);btn.textContent=animEnabled?'Animation On':'Enable Animation';updateAnimation()}
function updateAnimation(){const preview=document.getElementById('previewArea');const animType=document.getElementById('animType').value;const speed=document.getElementById('animSpeed').value+'s';const easing=document.getElementById('animEasing').value;const dir=document.getElementById('animDirection').value;preview.className='preview-area';preview.style.animation='';preview.style.backgroundSize='';if(animEnabled){preview.style.setProperty('--anim-speed',speed);if(animType==='flow'){preview.style.backgroundSize='200% 200%';preview.style.animation=`gradientFlow ${speed} ${easing} infinite ${dir}`;}else if(animType==='spin'){preview.style.animation=`gradientSpin ${speed} linear infinite ${dir}`;}else if(animType==='pulse'){preview.style.animation=`gradientPulse ${speed} ${easing} infinite ${dir}`;}else if(animType==='diag'){preview.style.backgroundSize='200% 200%';preview.style.animation=`gradientDiag ${speed} ${easing} infinite ${dir}`;}else if(animType==='radial'){preview.style.animation=`gradientRadial ${speed} ${easing} infinite ${dir}`;}}document.getElementById('speedVal').textContent=document.getElementById('animSpeed').value;renderCSS();const box=document.getElementById('animPreviewBox');box.style.background=getCSS();box.style.backgroundSize='200% 200%';box.style.animation=animEnabled?`gradientFlow ${speed} ${easing} infinite ${dir}`:'none'}
function updateAnimSpeed(){updateAnimation()}

/* Presets */
function renderPresets(){const el=document.getElementById('presetsContainer');el.innerHTML=Object.entries(presetCategories).map(([cat,presets])=>`<div class="preset-category">${cat}</div><div class="presets-grid">${presets.map((p,i)=>`<div class="preset-swatch" style="background:linear-gradient(135deg,${p.join(',')})" onclick="applyPreset('${cat}',${i})" title="${p[0]} to ${p[1]}"></div>`).join('')}</div>`).join('')+'<div class="preset-category">Random</div><div class="presets-grid"><button class="random-btn" onclick="randomGradient()" title="Random gradient">&#127922;</button></div>'}
function applyPreset(cat,i){const p=presetCategories[cat][i];if(!p)return;stops=p.map((c,j)=>({color:c,pos:Math.round(j/(p.length-1)*100)}));activeStop=0;updatePickerFromColor(p[0]);renderAll()}
function randomGradient(){const randColor=()=>'#'+Math.floor(Math.random()*16777215).toString(16).padStart(6,'0');const count=2+Math.floor(Math.random()*3);stops=[];for(let i=0;i<count;i++){stops.push({color:randColor(),pos:Math.round(i/(count-1)*100)})}activeStop=0;updatePickerFromColor(stops[0].color);angle=Math.floor(Math.random()*360);document.getElementById('angleInput').value=angle;renderAll();showToast('Random gradient generated')}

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
document.getElementById('pickerWrap').addEventListener('mousedown',e=>{pickerDragging='picker';handlePicker(e)});
document.getElementById('hueSliderWrap').addEventListener('mousedown',e=>{pickerDragging='hue';handleHue(e)});
document.addEventListener('mousemove',e=>{if(pickerDragging==='picker')handlePicker(e);if(pickerDragging==='hue')handleHue(e)});
document.addEventListener('mouseup',()=>pickerDragging=false);
document.getElementById('pickerWrap').addEventListener('touchstart',e=>{pickerDragging='picker';handlePicker(e.touches[0])},{passive:true});
document.getElementById('hueSliderWrap').addEventListener('touchstart',e=>{pickerDragging='hue';handleHue(e.touches[0])},{passive:true});
document.addEventListener('touchmove',e=>{if(pickerDragging==='picker')handlePicker(e.touches[0]);if(pickerDragging==='hue')handleHue(e.touches[0])});
document.addEventListener('touchend',()=>pickerDragging=false);
function handlePicker(e){const rect=document.getElementById('pickerWrap').getBoundingClientRect();pickerSat=Math.round(Math.max(0,Math.min(1,(e.clientX-rect.left)/rect.width))*100);pickerLit=Math.round((1-Math.max(0,Math.min(1,(e.clientY-rect.top)/rect.height)))*100);updateColorFromPicker()}
function handleHue(e){const rect=document.getElementById('hueSliderWrap').getBoundingClientRect();pickerHue=Math.round(Math.max(0,Math.min(1,(e.clientX-rect.left)/rect.width))*360);updateColorFromPicker()}
function updateColorFromPicker(){const hex=C.hslToHex(pickerHue,pickerSat,pickerLit);if(stops[activeStop])stops[activeStop].color=hex;updateInputsFromColor(hex);drawPicker();drawHue();renderAll()}
function updatePickerFromColor(hex){const[h,s,l]=C.hexToHsl(hex);pickerHue=h;pickerSat=s;pickerLit=l;updateInputsFromColor(hex);drawPicker();drawHue()}
function updateInputsFromColor(hex){const[r,g,b]=C.hexToRgb(hex);document.getElementById('hexInput').value=hex.toUpperCase();document.getElementById('rInput').value=r;document.getElementById('gInput').value=g;document.getElementById('bInput').value=b;document.getElementById('aInput').value=pickerAlpha}
document.getElementById('hexInput').addEventListener('input',e=>{let v=e.target.value;if(!v.startsWith('#'))v='#'+v;if(/^#?[0-9a-fA-F]{3,8}$/.test(v)){if(stops[activeStop])stops[activeStop].color=v;updatePickerFromColor(v);renderAll()}});
['rInput','gInput','bInput'].forEach(id=>{document.getElementById(id).addEventListener('input',()=>{const r=parseInt(document.getElementById('rInput').value)||0,g=parseInt(document.getElementById('gInput').value)||0,b=parseInt(document.getElementById('bInput').value)||0;const hex=C.rgbToHex(r,g,b);if(stops[activeStop])stops[activeStop].color=hex;updatePickerFromColor(hex);renderAll()})});

/* Preview Modes */
let previewMode='full';
function renderPreviewMode(){const box=document.getElementById('previewModeBox');const css=getCSS();if(previewMode==='full'){box.style.cssText=`background:${css};min-height:200px`;}else if(previewMode==='text'){box.style.cssText=`background:${css};-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;font-family:var(--font-display);font-size:48px;font-weight:700;text-align:center;padding:40px;display:flex;align-items:center;justify-content:center`;box.textContent='Gradient Text';}else if(previewMode==='card'){box.style.cssText=`padding:0;overflow:hidden`;box.innerHTML=`<div style="background:${css};padding:32px;color:#fff"><div style="font-size:12px;opacity:.7;text-transform:uppercase;letter-spacing:.1em;margin-bottom:8px">Category</div><div style="font-family:var(--font-display);font-size:24px;font-weight:700;margin-bottom:8px">Card Title</div><div style="font-size:14px;opacity:.85;line-height:1.5">A beautiful card with a gradient background using your custom colors.</div></div>`;}else if(previewMode==='button'){box.style.cssText=`display:flex;align-items:center;justify-content:center;min-height:200px;background:var(--wash)`;box.innerHTML=`<button style="background:${css};color:#fff;border:none;padding:14px 32px;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer;font-family:var(--font-sans)">Button Label</button>`;}else if(previewMode==='border'){box.style.cssText=`display:flex;align-items:center;justify-content:center;min-height:200px;background:var(--wash)`;box.innerHTML=`<div style="border:3px solid transparent;border-radius:12px;background:linear-gradient(var(--wash),var(--wash)) padding-box,${css} border-box;padding:32px;font-family:var(--font-display);font-size:18px;font-weight:600;text-align:center">Gradient Border</div>`;}}
document.querySelectorAll('.preview-mode-btn').forEach(btn=>{btn.addEventListener('click',()=>{document.querySelectorAll('.preview-mode-btn').forEach(b=>b.classList.remove('active'));btn.classList.add('active');previewMode=btn.dataset.mode;renderPreviewMode()})});

/* Tabs */
document.querySelectorAll('.tab-btn').forEach(btn=>{btn.addEventListener('click',()=>{document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));document.querySelectorAll('.tab-content').forEach(c=>c.classList.remove('active'));btn.classList.add('active');document.getElementById('tab-'+btn.dataset.tab).classList.add('active')})});

renderPresets();updatePickerFromColor('#630E33');renderAll();renderPreviewMode();initGrain();
window.addEventListener('resize',()=>{drawPicker();drawHue()});

/* Grain Generator */
let grainEnabled=false,grainAnimFrame=null,grainCanvas,grainCtx;
function initGrain(){grainCanvas=document.getElementById('grainCanvas');grainCtx=grainCanvas.getContext('2d');grainCanvas.style.display='none'}
function toggleGrain(){grainEnabled=!grainEnabled;const btn=document.getElementById('grainToggle');btn.classList.toggle('active',grainEnabled);btn.textContent=grainEnabled?'Grain On':'Enable Grain';updateGrain()}
function updateGrain(){
  const intensity=parseInt(document.getElementById('grainIntensity').value);
  const size=parseInt(document.getElementById('grainSize').value);
  const blend=document.getElementById('grainBlend').value;
  const opacity=parseInt(document.getElementById('grainOpacity').value);
  const animate=document.getElementById('grainAnimate').value;
  const type=document.getElementById('grainType').value;
  document.getElementById('grainOpacityVal').textContent=opacity;
  document.getElementById('previewArea').style.setProperty('--grain-opacity',opacity/100);
  grainCanvas.style.mixBlendMode=blend;
  grainCanvas.style.opacity=opacity/100;
  if(grainAnimFrame){cancelAnimationFrame(grainAnimFrame);grainAnimFrame=null}
  if(!grainEnabled){grainCanvas.style.display='none';return}
  grainCanvas.style.display='block';
  function renderGrain(){
    const w=grainCanvas.parentElement.clientWidth;const h=grainCanvas.parentElement.clientHeight;
    grainCanvas.width=w;grainCanvas.height=h;
    const imgData=grainCtx.createImageData(w,h);const data=imgData.data;
    if(type==='noise'){
      for(let i=0;i<data.length;i+=4){const v=Math.random()*255;data[i]=v;data[i+1]=v;data[i+2]=v;data[i+3]=intensity*2.55}
    }else if(type==='static'){
      for(let i=0;i<data.length;i+=4){const v=Math.random()>0.5?255:0;data[i]=v;data[i+1]=v;data[i+2]=v;data[i+3]=intensity*2}
    }else if(type==='dots'){
      for(let y=0;y<h;y+=size*2){for(let x=0;x<w;x+=size*2){if(Math.random()>0.5){for(let dy=0;dy<size;dy++){for(let dx=0;dx<size;dx++){const idx=((y+dy)*w+(x+dx))*4;if(idx<data.length-3){data[idx]=255;data[idx+1]=255;data[idx+2]=255;data[idx+3]=intensity*2.55}}}}}
    }else if(type==='lines'){
      for(let y=0;y<h;y++){if(y%size<1){for(let x=0;x<w;x++){const idx=(y*w+x)*4;data[idx]=255;data[idx+1]=255;data[idx+2]=255;data[idx+3]=intensity*2}}}
    }else if(type==='paper'){
      for(let i=0;i<data.length;i+=4){const v=Math.random()*40+115;data[i]=v;data[i+1]=v;data[i+2]=v;data[i+3]=intensity*1.5}
    }
    grainCtx.putImageData(imgData,0,0);
    if(animate!=='off'&&grainEnabled){
      const fps=animate==='slow'?8:animate==='medium'?15:30;
      setTimeout(()=>{grainAnimFrame=requestAnimationFrame(renderGrain)},1000/fps)
    }
  }
  renderGrain();
  // Update grain preview box
  const grainPreview=document.getElementById('grainPreview');
  grainPreview.style.background=getCSS();
  const existingCanvas=grainPreview.querySelector('canvas');
  if(existingCanvas)existingCanvas.remove();
  const pc=document.createElement('canvas');
  pc.style.cssText='width:100%;height:100%;position:absolute;top:0;left:0;mix-blend-mode:'+blend;
  grainPreview.appendChild(pc);
  const pctx=pc.getContext('2d');
  pc.width=grainPreview.clientWidth;pc.height=grainPreview.clientHeight;
  const pid=pctx.createImageData(pc.width,pc.height);const pd=pid.data;
  for(let i=0;i<pd.length;i+=4){const v=Math.random()*255;pd[i]=v;pd[i+1]=v;pd[i+2]=v;pd[i+3]=intensity*2.55}
  pctx.putImageData(pid,0,0);
}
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
		'color-wheel'        => array( 'Colour wheel',       '/color-palette-generator/' ),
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
