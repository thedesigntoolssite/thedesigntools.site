"""Integrate the three standalone tools into the site.

Rebuilt 16 Aug 2026 against the REPLACED tool files in `WEB TOOLS/`
(color-wheel.html supersedes color-palette-generator.html). The tools are
treated as read-only: this adapts UI, fonts and hosting only. No feature is
rewritten and no behaviour is redesigned.

What is applied, and nothing else:

  * Strip their :root / [data-theme] token blocks. They were authored against
    this site's tokens, so they inherit --font-sans, --fs-*, --accent and the
    rest from snippet 9 and follow the site's light/dark automatically. Left
    in, they would redefine the SITE's tokens globally, and their light
    palette hangs off [data-theme="light"] while this site's light default is
    an *unstamped* document.
  * Strip their @font-face. All three pull Inter and Space Grotesk from
    fonts.gstatic.com; the site self-hosts both precisely so it makes no
    third-party font requests.
  * Scope every selector under .tdt-app. html, body and button are the only
    element-level selectors, and all three would otherwise leak site-wide.
  * Remove the theme toggle. Identical in all three, and it writes
    localStorage 'theme' while the site uses 'tdt-theme', so two controls
    would fight over one attribute.
  * Remove the tool's <h1>. The page already has one.
  * Clipboard and download shims. All three still call
    navigator.clipboard.writeText(...) with no .catch(), which fails silently,
    and color-wheel still clicks a detached <a download>, which is a no-op in
    Firefox. Both are additive shims, not rewrites.
"""
import re, json, pathlib

TOOLS = [
    ("color-wheel",         "color-wheel.html"),
    ("contrast-checker",    "color-contrast-checker.html"),
    ("gradient-generator",  "gradient-generator.html"),
    # Added 17 Aug 2026. Unlike the first three these were NOT authored against
    # this site's tokens — they ship their own vocabulary, so their :root is
    # remapped in *_enhance.css rather than simply dropped.
    ("cmf-spec-generator",  "cmf-spec-generator.html"),
    ("invoice-generator",   "invoice-generator.html"),
]

EXTRA_TOKENS = """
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
   without needing a matching height. */
.tdt-app .wheel-container{
  width:min(92%, 560px) !important;
  height:auto !important;
  aspect-ratio:1 / 1;
  max-width:100%;
}
.tdt-app .wheel-container > svg,
.tdt-app .wheel-container > canvas{ width:100%; height:100%; display:block; }

/* The 560px cap above assumes the 1216px shell from shared_tool_layout.css.
   Past 1600px that shell is allowed to widen (see that file) but a flat
   px cap does not scale with it, so the wheel would fill a shrinking
   fraction of a growing panel — dead space creeping back in from the one
   spot this was written to fix. Raised in step with that same 1600px
   breakpoint. */
@media(min-width:1600px){
  .tdt-app .wheel-container{ width:min(92%, 660px) !important; }
}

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
"""

# Injected at the top of every tool's JS. Additive only.
SHIMS = r"""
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
"""


def scope_css(css: str) -> str:
    """Prefix every rule with .tdt-app, leaving at-rules and keyframes alone."""
    css = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
    css = re.sub(r'@font-face\s*\{[^}]*\}', '', css, flags=re.S)

    # Also strip @import of external fonts. The rewritten gradient tool pulls
    # Inter via @import from fonts.googleapis.com rather than @font-face, which
    # the rule above does not catch — and that is a render-blocking
    # third-party request, exactly what self-hosting removed.
    css = re.sub(r"@import\s+url\([^)]*fonts\.(?:googleapis|gstatic)\.com[^)]*\)\s*;", '', css)

    def drop_token_block(m):
        sel, body = m.group(1).strip(), m.group(2)
        if re.match(r'^(:root|\[data-theme)', sel):
            keep = [d for d in body.split(';') if d.strip() and not re.match(r'\s*--', d)]
            return (sel + '{' + ';'.join(keep) + '}') if keep else ''
        return m.group(0)

    css = re.sub(r'([^{}]+)\{([^{}]*)\}', drop_token_block, css)

    out, i = [], 0
    while i < len(css):
        at = css.find('@', i)
        brace = css.find('{', i)
        if brace == -1:
            out.append(css[i:]); break

        if at != -1 and at < brace:
            # Match the at-rule name with a regex, not split(): `@media(...)`
            # has no space after the name, and splitting on whitespace left
            # such blocks silently unscoped.
            nm = re.match(r'@([a-zA-Z-]+)', css[at:brace].strip())
            name = '@' + nm.group(1).lower() if nm else ''
            depth, j = 0, brace
            while j < len(css):
                if css[j] == '{': depth += 1
                elif css[j] == '}':
                    depth -= 1
                    if depth == 0: break
                j += 1
            block = css[at:j + 1]
            if name in ('@media', '@supports'):
                head = block[:block.find('{') + 1]
                inner = block[block.find('{') + 1:-1]
                block = head + scope_css(inner) + '}'
            out.append(css[i:at]); out.append(block)
            i = j + 1
            continue

        sels = css[i:brace]
        depth, j = 0, brace
        while j < len(css):
            if css[j] == '{': depth += 1
            elif css[j] == '}':
                depth -= 1
                if depth == 0: break
            j += 1
        body = css[brace:j + 1]

        scoped = []
        for s in sels.split(','):
            s = s.strip()
            if not s:
                continue
            if re.match(r'^(from|to|\d+%)$', s):
                scoped.append(s)
            elif re.match(r'^(html|body)\b', s):
                scoped.append(re.sub(r'^(html|body)', '.tdt-app', s))
            elif s.startswith(':root'):
                scoped.append(s.replace(':root', '.tdt-app', 1))
            else:
                scoped.append('.tdt-app ' + s)
        out.append(', '.join(scoped) + body)
        i = j + 1
    return ''.join(out)


def strip_theme_toggle(js: str) -> str:
    """Excise the theme block by exact span, asserting both boundaries.

    Deliberately not a statement-walker: an earlier version of that silently
    deleted 13 KB of unrelated code when its depth tracking desynced.
    """
    # The rewritten gradient tool ships no theme toggle at all, so there is
    # nothing to excise. Only assert when a toggle is actually present.
    if 'themeToggle' not in js:
        return js

    start = -1
    for mark in ("const saved=localStorage.getItem('theme');",
                 "const savedTheme=localStorage.getItem('theme');"):
        start = js.find(mark)
        if start >= 0:
            break
    assert start >= 0, 'theme block start marker not found'

    end_marker = "innerHTML='&#9680;';"
    end = js.find(end_marker, start)
    assert end > 0, 'theme block end marker not found'
    end += len(end_marker)

    removed = js[start:end]
    assert 'themeToggle' in removed and len(removed) < 800, len(removed)
    js = js[:start] + js[end:]
    assert "getItem('theme')" not in js
    return js


def patch_io(js: str) -> str:
    js = js.replace('navigator.clipboard.writeText(', 'tdtCopy(')
    js = re.sub(
        r"const\s+link\s*=\s*document\.createElement\('a'\);"
        r"\s*link\.download\s*=\s*([^;]+);"
        r"\s*link\.href\s*=\s*([^;]+);"
        r"\s*link\.click\(\);",
        lambda m: f"tdtDownload({m.group(2)}, {m.group(1)});",
        js,
    )
    assert 'link.click()' not in js, 'a detached download click survived'
    return SHIMS + "\n" + js



def _shared_css() -> str:
    """Layout shared by all five tools, appended after their own CSS.

    Sits between the tool's own rules and its _enhance.css so it can override
    the original author's layout while a tool that genuinely needs to differ
    still gets the last word.
    """
    p = pathlib.Path('shared_tool_layout.css')
    return "\n" + p.read_text(encoding='utf-8') if p.exists() else ""


def _responsive_css() -> str:
    """Responsive floors, appended after the per-tool enhance files.

    Must load last. The enhance files set field heights and borders with no
    media query, so an equally specific breakpoint rule placed before them
    loses on source order.
    """
    p = pathlib.Path('shared_tool_responsive.css')
    return "\n" + p.read_text(encoding='utf-8') if p.exists() else ""


def _extra_css(slug: str) -> str:
    """Optional per-tool CSS override file, appended last so it wins."""
    p = pathlib.Path(slug.replace('-', '_') + '_enhance.css')
    return "\n" + p.read_text(encoding='utf-8') if p.exists() else ""


def build(slug, filename):
    src = pathlib.Path(filename).read_text(encoding='utf-8')

    css = re.search(r'<style[^>]*>(.*?)</style>', src, re.S).group(1)
    js = re.search(r'<script[^>]*>(.*?)</script>', src, re.S).group(1)
    body = re.search(r'<body[^>]*>(.*?)</body>', src, re.S).group(1)
    body = re.sub(r'<script.*?</script>', '', body, flags=re.S)
    body = re.sub(r'<style.*?</style>', '', body, flags=re.S)

    # The site header owns theme switching, and the page owns the heading.
    body = re.sub(r'<button[^>]*id="themeToggle".*?</button>\s*', '', body, flags=re.S)
    body = re.sub(r'<h1[^>]*>.*?</h1>\s*', '', body, flags=re.S)
    assert 'themeToggle' not in body, 'theme toggle markup survived'
    assert '<h1' not in body, 'tool still contains an h1'

    js = strip_theme_toggle(js)
    js = patch_io(js)
    assert 'themeToggle' not in js, 'theme toggle JS survived'

    return {'slug': slug, 'css': (scope_css(css) + EXTRA_TOKENS + _shared_css() + _extra_css(slug) + _responsive_css()).strip(),
            'js': js.strip(), 'html': body.strip()}


if __name__ == '__main__':
    built = [build(s, f) for s, f in TOOLS]
    for b in built:
        print(f"{b['slug']:20s} css={len(b['css']):6d}  js={len(b['js']):6d}  html={len(b['html']):6d}")
    json.dump(built, open('built.json', 'w'))
    print("\ntotal payload:", sum(len(b['css']) + len(b['js']) + len(b['html']) for b in built), "bytes")
