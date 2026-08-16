"""Turn the three standalone tool files into one Code Snippets PHP file.

The tools were authored against this site's design tokens already
(--font-sans, --fs-*, --accent, --ease-spring, data-theme), so integration is
mostly subtraction:

  * Drop their :root and [data-theme] token blocks. Left in place they would
    redefine the SITE's tokens globally — and their light palette hangs off
    [data-theme="light"], while this site's light default is an *unstamped*
    document, so the tools would render with the wrong palette anyway.
  * Scope every remaining selector under .tdt-app so nothing leaks.
  * Re-add the six genuinely tool-specific tokens the site does not define.
  * Strip the palette generator's own theme toggle: it writes localStorage
    'theme' while the site uses 'tdt-theme', so two controls would fight.
"""
import re, json, pathlib

TOOLS = [
    ("palette-generator",  "color-palette-generator.html"),
    ("contrast-checker",   "color-contrast-checker.html"),
    ("gradient-generator", "gradient-generator.html"),
]

# Tool-specific tokens the site does not define. Scoped to the wrapper, and
# given values from the site palette so they theme correctly.
EXTRA_TOKENS = """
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
"""


def scope_css(css: str) -> str:
    """Prefix every rule with .tdt-app, leaving at-rules and keyframes alone."""
    css = re.sub(r'/\*.*?\*/', '', css, flags=re.S)

    # The tools ship their own @font-face pointing at fonts.gstatic.com. The
    # site already self-hosts Inter and Space Grotesk precisely so it makes no
    # third-party font requests; leaving these in would put them straight back.
    css = re.sub(r'@font-face\s*\{[^}]*\}', '', css, flags=re.S)

    # Remove token blocks that would clobber the site's design system.
    def drop_token_block(m):
        sel, body = m.group(1).strip(), m.group(2)
        if re.match(r'^(:root|\[data-theme)', sel):
            # Keep only declarations that are NOT design tokens we inherit.
            keep = [d for d in body.split(';')
                    if d.strip() and not re.match(r'\s*--', d)]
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
            # Copy the whole at-rule block verbatim, but scope inside @media.
            # Match the name with a regex, not split() — `@media(max-width:900px)`
            # has no space after the name, so splitting on whitespace produced
            # "@media(max-width:900px)" and the block silently went unscoped.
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
                # The tool's page-level styles become the wrapper's styles.
                scoped.append(re.sub(r'^(html|body)', '.tdt-app', s))
            elif s.startswith(':root'):
                scoped.append(s.replace(':root', '.tdt-app', 1))
            else:
                scoped.append('.tdt-app ' + s)
        out.append(', '.join(scoped) + body)
        i = j + 1
    return ''.join(out)


def strip_statement(js: str, needle: str, back_to_stmt_start: bool = False) -> str:
    """Delete the whole JS statement containing `needle`.

    A regex cannot do this: cutting at the first `;` lands *inside* the arrow
    function body and leaves dangling code, which is exactly how this shipped a
    SyntaxError the first time. Walk the brackets instead and stop at the
    semicolon that is actually at depth zero.
    """
    i = js.find(needle)
    if i < 0:
        return js

    start = i
    if back_to_stmt_start:
        # Walk back to the start of the declaration (const/let/var) or statement.
        j = js.rfind(';', 0, i)
        k = js.rfind('\n', 0, i)
        start = max(j + 1, k + 1, 0)

    depth_p = depth_b = depth_c = 0
    in_str = None
    j = i
    while j < len(js):
        ch = js[j]
        if in_str:
            if ch == '\\':
                j += 2
                continue
            if ch == in_str:
                in_str = None
        elif ch in '"\'`':
            in_str = ch
        elif ch == '(':
            depth_p += 1
        elif ch == ')':
            depth_p -= 1
        elif ch == '[':
            depth_b += 1
        elif ch == ']':
            depth_b -= 1
        elif ch == '{':
            depth_c += 1
        elif ch == '}':
            depth_c -= 1
        elif ch == ';' and depth_p == 0 and depth_b == 0 and depth_c == 0:
            return js[:start] + js[j + 1:]
        j += 1
    return js


# Injected at the top of every tool's JS.
#
# All three tools called navigator.clipboard.writeText(...).then(...) with no
# .catch(). That API rejects for perfectly ordinary reasons — the document not
# being focused, a permissions policy, an insecure context — and with no catch
# the failure is completely silent: no copy, no toast, no error. That is the
# "I can't copy the code" report.
#
# tdtCopy always resolves to a boolean and falls back to the execCommand
# textarea trick, which works in every browser we care about including Safari.
CLIPBOARD_SHIM = r"""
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
"""


def patch_io(js: str) -> str:
    """Route every clipboard write and download through the shims above."""
    before_clip = js.count('navigator.clipboard.writeText')
    js = js.replace('navigator.clipboard.writeText(', 'tdtCopy(')
    after_clip = js.count('tdtCopy(')
    assert after_clip >= before_clip, 'clipboard rewrite lost a call site'

    # Palette PNG export: link.download = ...; link.href = ...; link.click()
    js = re.sub(
        r"const\s+link\s*=\s*document\.createElement\('a'\);"
        r"\s*link\.download\s*=\s*([^;]+);"
        r"\s*link\.href\s*=\s*([^;]+);"
        r"\s*link\.click\(\);",
        lambda m: f"tdtDownload({m.group(2)}, {m.group(1)});",
        js,
    )
    assert 'link.click()' not in js, 'a detached download click survived'
    return CLIPBOARD_SHIM + "\n" + js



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

    # Each tool carries its own <h1> and description, which repeat the page
    # title and lede verbatim. Left in, the page shipped THREE h1 elements
    # (theme title, page content, tool chrome) and said the same sentence
    # three times. The page owns the heading; the app is the app.
    body = re.sub(r'<div class="sidebar-header">.*?</div>', '', body, flags=re.S)
    body = re.sub(r'<h1[^>]*>.*?</h1>\s*', '', body, flags=re.S)
    body = re.sub(r'<p class="page-desc">.*?</p>\s*', '', body, flags=re.S)
    assert '<h1' not in body, 'tool still contains an h1'

    if slug == 'palette-generator':
        # Lead with the colour wheel, the way Adobe's colour wheel page does.
        # The wheel is what people come to a colour tool for; the hex/slider
        # panel is the fallback, not the front door. drawColorWheel() already
        # runs on init via generatePalette(), so nothing needs re-wiring.
        swaps = [
            ('<div class="tab active" data-tab="primary">', '<div class="tab" data-tab="primary">'),
            ('<div class="tab" data-tab="wheel">', '<div class="tab active" data-tab="wheel">'),
            ('<div class="tab-content wheel-section" id="tab-wheel" style="display:none">',
             '<div class="tab-content wheel-section" id="tab-wheel">'),
        ]
        for old, new in swaps:
            assert old in body, f'tab swap anchor missing: {old[:50]}'
            body = body.replace(old, new, 1)
        # The primary panel carries an extra class and no inline display, so
        # hide it explicitly now that the wheel is the landing view.
        old_primary = '<div class="tab-content primary-tab" id="tab-primary">'
        assert old_primary in body, 'primary tab anchor missing'
        body = body.replace(
            old_primary,
            '<div class="tab-content primary-tab" id="tab-primary" style="display:none">', 1)

        # Remove the tool's own theme toggle button and its listener; the site
        # header already owns theme switching, and the tool wrote localStorage
        # 'theme' while the site uses 'tdt-theme', so the two would fight.
        body = re.sub(r'<button[^>]*id="themeToggle".*?</button>', '', body, flags=re.S)
        # Excise the theme block by exact span, not by walking statements.
        # The statement-walking version silently deleted ~13 KB of unrelated
        # code when its depth tracking desynced, so this asserts on both
        # boundaries instead and fails loudly rather than shipping wreckage.
        start = js.index("const saved=localStorage.getItem('theme');")
        end_marker = "innerHTML='&#9680;';"
        end = js.index(end_marker, start) + len(end_marker)
        removed = js[start:end]
        assert 'themeToggle' in removed and len(removed) < 700, len(removed)
        assert removed.count('ColorMath') == 0, 'span overshot into tool code'
        js = js[:start] + js[end:]
        assert 'themeToggle' not in js and "getItem('theme')" not in js

    js = patch_io(js)

    # Per-tool enhancements appended after the tool's own script, so every
    # function it defines is already in scope.
    enh = pathlib.Path(f'{slug.replace("-", "_")}_enhance.js')
    if slug == 'palette-generator':
        enh = pathlib.Path('palette_enhance.js')
    if enh.exists():
        js = js + "\n" + enh.read_text(encoding='utf-8')

    return {
        'slug': slug,
        # EXTRA_TOKENS must be appended, not merely defined — it carries the six
        # tokens the site does not provide (--sidebar-w, --accent2, --green,
        # --red, --angle, --anim-speed) and the fixed-height CLS reservation.
        # Without it those styles silently resolve to nothing.
        'css': (scope_css(css) + EXTRA_TOKENS + _extra_css(slug)).strip(),
        'js': js.strip(),
        'html': body.strip(),
    }


if __name__ == '__main__':
    built = [build(s, f) for s, f in TOOLS]
    for b in built:
        print(f"{b['slug']:20s} css={len(b['css']):6d}  js={len(b['js']):6d}  html={len(b['html']):6d}")
    json.dump(built, open('built.json', 'w'))
    print("\ntotal payload:", sum(len(b['css']) + len(b['js']) + len(b['html']) for b in built), "bytes")
