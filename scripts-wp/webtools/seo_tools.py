"""SEO for the three tool pages.

Two audiences, and they want different things.

Google wants a page that answers the query without a click: an exact-match
title, a description that says what it does and that it is free, HowTo-style
structure, and an FAQ block eligible for rich results.

AI crawlers (GPTBot, ClaudeBot, PerplexityBot, Google-Extended) don't render
JavaScript, so an interactive tool is an empty box to them. They rank and cite
on *prose*: unambiguous statements of what the tool does, what it costs, what
it does not collect, and the definitions around it. That is why each page gets
a plain-language explainer beneath the app rather than relying on the widget.
"""
import os, json, subprocess, tempfile, time

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]

PAGES = {
    1098: {
        'slug': 'color-palette-generator',
        'seo_title': 'Free Colour Palette Generator',
        'desc': 'Free colour palette generator with an interactive colour wheel. Harmony '
                'rules, WCAG contrast data and copy-ready CSS. No signup, runs in browser.',
        'kw': 'color palette generator',
        'body': """
<h2>What this tool does</h2>
<p>The colour palette generator builds a set of colours that work together, starting from
one base colour and applying a <strong>colour harmony rule</strong> — a fixed geometric
relationship on the colour wheel. It is free, requires no account, and runs entirely in
your browser.</p>

<h2>How to generate a colour palette</h2>
<ol>
<li><strong>Pick a base colour</strong> by dragging on the colour wheel, or enter a hex
value directly.</li>
<li><strong>Choose a harmony rule.</strong> Analogous, complementary, triadic, tetradic,
monochromatic, split-complementary or compound.</li>
<li><strong>Lock the colours you want to keep</strong> and regenerate the rest.</li>
<li><strong>Check the contrast</strong> between your text and background pairs.</li>
<li><strong>Copy or export</strong> as HEX, RGB, HSL, CSS custom properties or Tailwind
config.</li>
</ol>

<h2>The colour harmony rules, briefly</h2>
<ul>
<li><strong>Complementary</strong> — two colours opposite each other on the wheel. Highest
contrast, strong for calls to action, tiring across large areas.</li>
<li><strong>Analogous</strong> — three neighbouring colours. Calm and cohesive, but low
contrast, so it needs a deliberate accent.</li>
<li><strong>Triadic</strong> — three colours evenly spaced. Vibrant and balanced; usually
best with one dominant and two accents.</li>
<li><strong>Monochromatic</strong> — one hue at varying lightness. Always coherent, and the
safest choice when you are unsure.</li>
<li><strong>Split-complementary</strong> — a base plus the two neighbours of its
complement. Most of the contrast, less of the tension.</li>
<li><strong>Tetradic</strong> — two complementary pairs. The richest and the hardest to
balance.</li>
</ul>

<h2>Frequently asked questions</h2>
<h3>Is this colour palette generator free?</h3>
<p>Yes. It is completely free, with no account, no usage limit and no watermark on
anything you export.</p>
<h3>Does it upload or store my colours?</h3>
<p>No. Everything is calculated in your browser. Nothing is sent to our servers and nothing
is stored on them. Saved palettes live in your own browser's local storage.</p>
<h3>How many colours does it generate?</h3>
<p>Five per palette, which is the standard size for a UI palette: a primary, a secondary
and three supporting colours.</p>
<h3>Can I check accessibility from here?</h3>
<p>Yes — contrast ratios are shown against WCAG AA and AAA. For a specific pair, use the
<a href="/color-contrast-checker/">contrast checker</a>.</p>
<h3>What formats can I export?</h3>
<p>HEX, RGB, HSL, CSS custom properties, SCSS variables, Tailwind config and PNG.</p>
""",
    },
    1099: {
        'slug': 'color-contrast-checker',
        'seo_title': 'WCAG Colour Contrast Checker',
        'desc': 'Free WCAG contrast checker. Get the exact ratio for any colour pair, with '
                'AA and AAA pass or fail for normal and large text. No signup, runs in browser.',
        'kw': 'color contrast checker',
        'body': """
<h2>What this tool does</h2>
<p>The contrast checker measures the <strong>contrast ratio</strong> between two colours and
tells you whether that pair meets the WCAG 2.1 accessibility thresholds. It is free,
requires no account, and runs entirely in your browser.</p>

<h2>WCAG contrast requirements</h2>
<table>
<thead><tr><th>Content</th><th>AA (minimum)</th><th>AAA (enhanced)</th></tr></thead>
<tbody>
<tr><td>Normal text (under 18.66px bold / 24px regular)</td><td>4.5:1</td><td>7:1</td></tr>
<tr><td>Large text (18.66px bold or 24px regular and above)</td><td>3:1</td><td>4.5:1</td></tr>
<tr><td>Icons, form borders and other meaningful non-text</td><td>3:1</td><td>—</td></tr>
</tbody>
</table>
<p>AA is the level referenced by accessibility legislation in the UK, EU and US. AAA is a
stretch target, not a normal requirement.</p>

<h2>How to check colour contrast</h2>
<ol>
<li><strong>Enter your foreground colour</strong> — the text colour.</li>
<li><strong>Enter your background colour</strong> — the surface it actually sits on.</li>
<li><strong>Read the ratio</strong> and the AA/AAA badges for normal and large text.</li>
<li><strong>Preview it</strong> on a realistic component to judge it in context.</li>
<li><strong>Apply a suggested fix</strong> if the pair fails.</li>
</ol>

<h2>The mistake that ships inaccessible palettes</h2>
<p>Contrast must be measured against the surface a colour is <em>actually painted on</em>,
not against white. A grey that passes on white can fail on a tinted card, and checking the
convenient pair rather than the real one is the most common reason a palette that was
"checked" still ships inaccessible.</p>

<h2>Frequently asked questions</h2>
<h3>Is this contrast checker free?</h3>
<p>Yes, with no account and no usage limit.</p>
<h3>What contrast ratio do I need?</h3>
<p>4.5:1 for normal text and 3:1 for large text to meet WCAG AA. AAA requires 7:1 and 4.5:1
respectively.</p>
<h3>Does passing make my site accessible?</h3>
<p>No. Contrast is one WCAG success criterion among many. It is necessary, not sufficient,
and this is not a legal compliance audit.</p>
<h3>Does it store my colours?</h3>
<p>No. Everything is calculated in your browser and nothing is sent to or stored on our
servers.</p>
<h3>Where do I get colours to test?</h3>
<p>The <a href="/color-palette-generator/">palette generator</a> produces palettes with
contrast data already attached.</p>
""",
    },
    1100: {
        'slug': 'css-gradient-generator',
        'seo_title': 'Free CSS Gradient Generator',
        'desc': 'Free CSS gradient generator for linear, radial and conic gradients. Live '
                'preview, unlimited stops, copy-ready CSS. No signup, runs in browser.',
        'kw': 'css gradient generator',
        'body': """
<h2>What this tool does</h2>
<p>The CSS gradient generator builds <strong>linear, radial and conic gradients</strong>
visually and gives you production-ready CSS to copy. It is free, requires no account, and
runs entirely in your browser.</p>

<h2>How to create a CSS gradient</h2>
<ol>
<li><strong>Choose a gradient type</strong> — linear, radial or conic.</li>
<li><strong>Set your colour stops.</strong> Add as many as you need and drag to reposition.</li>
<li><strong>Adjust the angle</strong> or the centre point.</li>
<li><strong>Preview it live</strong> at full width.</li>
<li><strong>Copy the CSS</strong>, or export as custom properties, SCSS or Tailwind.</li>
</ol>

<h2>Which gradient type to use</h2>
<ul>
<li><strong>Linear</strong> — runs along an angle. The workhorse: backgrounds, buttons,
overlays.</li>
<li><strong>Radial</strong> — spreads from a point. Glows, spotlights, soft vignettes.</li>
<li><strong>Conic</strong> — sweeps around a centre. Pie charts, colour wheels, angular
sheens.</li>
</ul>

<h2>Why some gradients look muddy</h2>
<p>Interpolating two colours in sRGB passes through the midpoint of their RGB values, and
for complementary colours that midpoint is a desaturated grey. It is why a blue-to-orange
gradient develops a dead band in the middle.</p>
<p>The fix is a third stop that keeps saturation up through the transition, rather than
letting the browser take the direct route.</p>

<h2>Frequently asked questions</h2>
<h3>Is this CSS gradient generator free?</h3>
<p>Yes, with no account and no usage limit.</p>
<h3>What CSS does it produce?</h3>
<p>Standard <code>background-image</code> declarations using <code>linear-gradient()</code>,
<code>radial-gradient()</code> or <code>conic-gradient()</code>, plus optional CSS custom
properties, SCSS and Tailwind output.</p>
<h3>Do conic gradients work everywhere?</h3>
<p>They are supported in all current browsers but not in older ones. Provide a flat-colour
fallback if you support legacy versions. Linear and radial gradients have universal
support.</p>
<h3>How many colour stops can I add?</h3>
<p>As many as you need. Two is typical; three or more gives you control over the midpoint.</p>
<h3>Does it store anything?</h3>
<p>No. The gradient is built and previewed entirely in your browser, and nothing is sent to
or stored on our servers.</p>
""",
    },
}


def rest(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"https://thedesigntools.site/wp-json/wp/v2{path}",
            "-u", f"{U}:{P}", "--max-time", "60"]
    fn = None
    if payload is not None:
        fd, fn = tempfile.mkstemp(suffix=".json")
        with os.fdopen(fd, "w") as f:
            json.dump(payload, f)
        args += ["-H", "Content-Type: application/json", "--data-binary", "@" + fn]
    r = subprocess.run(args, capture_output=True, text=True, stdin=subprocess.DEVNULL)
    if fn:
        os.unlink(fn)
    try:
        return json.loads(r.stdout)
    except json.JSONDecodeError:
        return {"_raw": r.stdout[:200]}


if __name__ == "__main__":
    import sys
    sys.argv = ['publish.py', 'none']
    exec(open('../publish.py').read().split("action = sys.argv[1]")[0])
    handshake()

    MARK = '<!--tdt-seo-->'
    for pid, p in PAGES.items():
        cur = rest("GET", f"/pages/{pid}?context=edit")
        content = cur.get('content', {}).get('raw', '')
        if MARK in content:
            print(f"  {pid} {p['slug']}: seo body already present, skipping")
        else:
            # Insert the explainer AFTER the app but BEFORE the newsletter.
            nl = '<div class="tdt-app-newsletter">'
            addition = MARK + "\n" + p['body'].strip() + "\n"
            if nl in content:
                content = content.replace(nl, addition + nl, 1)
            else:
                content = content.rstrip() + "\n" + addition
            res = rest("POST", f"/pages/{pid}", {"content": content})
            print(f"  {pid} {p['slug']}: body {'ok' if res.get('id') else res}")

        assert len(p['desc']) <= 160, (p['slug'], len(p['desc']))
        seo = tool("wsp_rankmath_update_seo", {
            "id": pid, "seo_title": p['seo_title'],
            "meta_description": p['desc'], "focus_keyword": p['kw'],
        })
        print(f"       seo: {'ok' if seo.get('success') else seo}")
        time.sleep(0.3)
