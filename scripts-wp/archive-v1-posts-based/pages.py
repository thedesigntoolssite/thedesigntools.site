import os
import json, subprocess, sys, tempfile, os

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
APP_PW = os.environ["WP_APP_PASSWORD"]  # export WP_APP_PASSWORD before running

def api_call(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{API}/{path}", "-u", f"{USER}:{APP_PW}"]
    fname = None
    if payload is not None:
        with tempfile.NamedTemporaryFile(mode="w", suffix=".json", delete=False) as f:
            json.dump(payload, f)
            fname = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fname}"]
    result = subprocess.run(args, capture_output=True, text=True)
    if fname:
        os.unlink(fname)
    try:
        return json.loads(result.stdout)
    except json.JSONDecodeError:
        print(f"ERROR non-JSON: {result.stdout[:500]}", file=sys.stderr)
        return None

# ---------- ABOUT PAGE ----------
about_content = """<!-- wp:html -->
<div class="tdt-hero" style="padding:80px 24px 56px;">
  <h1 style="font-size:44px;">About The Design Tools</h1>
  <p>The definitive, weekly-updated directory of tools for every design discipline.</p>
</div>
<!-- /wp:html -->

<!-- wp:group {"className":"tdt-section"} -->
<div class="wp-block-group tdt-section" style="max-width:760px;">

<!-- wp:heading {"level":2} -->
<h2>Our Mission</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>To become the definitive, weekly-updated curated directory of tools for every design discipline &mdash; digital product design, graphic design, physical product design, and architecture. We save professionals time and money through meticulous curation, exclusive discount codes, and trusted editorial guidance.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2>Our Vision</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>A single, go-to hub where any creative professional &mdash; whether building a mobile app, a brand identity, a chair, or a building &mdash; finds their next essential tool at the best price.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2>Who We Serve</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We built this directory for the complete creative ecosystem:</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul>
<li><strong>Digital Product Designers</strong> &mdash; UX/UI, interaction design, design systems</li>
<li><strong>Graphic Designers</strong> &mdash; branding, print, illustration, motion</li>
<li><strong>Industrial &amp; Physical Product Designers</strong> &mdash; CAD, prototyping, manufacturing</li>
<li><strong>Architects</strong> &mdash; BIM, parametric design, rendering</li>
<li><strong>Creative Directors</strong> &mdash; workflow optimization, team tooling</li>
</ul>
<!-- /wp:list -->

<!-- wp:heading {"level":2} -->
<h2>How We Curate</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Every tool in our directory is hand-picked, not auto-scraped. We evaluate pricing, learning curve, integrations, and real-world strengths and drawbacks before a tool earns a place here. We update the directory weekly &mdash; adding new tools, refreshing pricing, and retiring anything that no longer holds up.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2>How We Make Money</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Some links in our directory are affiliate links &mdash; if you sign up through them, we may earn a commission at no extra cost to you. This never affects which tools we recommend or how we describe them. Our editorial opinions are ours alone.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2>Get in Touch</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Have a tool we should feature, a correction, or a partnership idea? Email us at <a href="mailto:hello@thedesigntools.site">hello@thedesigntools.site</a>.</p>
<!-- /wp:paragraph -->

</div>
<!-- /wp:group -->
"""

resp = api_call("POST", "pages", {
    "title": "About",
    "slug": "about",
    "content": about_content,
    "status": "publish",
})
print("ABOUT:", resp.get("id") if resp else resp, resp.get("link") if resp else "")

# ---------- DEALS PAGE ----------
deals_content = """<!-- wp:html -->
<div class="tdt-hero" style="padding:80px 24px 56px;">
  <h1 style="font-size:44px;">Deals &amp; Free Tools</h1>
  <p>Free tiers, generous trials, and student discounts worth knowing about &mdash; updated as we find them.</p>
</div>
<!-- /wp:html -->

<!-- wp:group {"className":"tdt-section"} -->
<div class="wp-block-group tdt-section" style="max-width:760px;">

<!-- wp:paragraph -->
<p>We're actively building out exclusive partner discount codes &mdash; check back weekly. In the meantime, here are tools in our directory that are <strong>completely free</strong> or offer a <strong>generous free tier</strong>, so you can start building today without spending anything.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2>100% Free &amp; Open Source</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul>
<li><a href="/blender/">Blender</a> &mdash; full 3D suite, completely free</li>
<li><a href="/freecad/">FreeCAD</a> &mdash; open-source parametric CAD</li>
<li><a href="/gimp/">GIMP</a> &mdash; free Photoshop alternative</li>
<li><a href="/krita/">Krita</a> &mdash; free digital painting app</li>
<li><a href="/penpot/">Penpot</a> &mdash; open-source Figma alternative</li>
<li><a href="/excalidraw/">Excalidraw</a> &mdash; free collaborative whiteboarding</li>
<li><a href="/grasshopper/">Grasshopper</a> &mdash; free parametric design plugin for Rhino</li>
<li><a href="/google-fonts/">Google Fonts</a> &mdash; free, open-source typefaces</li>
</ul>
<!-- /wp:list -->

<!-- wp:heading {"level":2} -->
<h2>Generous Free Tiers</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul>
<li><a href="/figma/">Figma</a> &mdash; free for individuals and small teams</li>
<li><a href="/canva/">Canva</a> &mdash; free plan covers most everyday design needs</li>
<li><a href="/notion/">Notion</a> &mdash; generous free tier for individuals</li>
<li><a href="/fusion-360/">Fusion 360</a> &mdash; free for students, hobbyists, and startups</li>
<li><a href="/sketchup/">SketchUp</a> &mdash; free web-based version available</li>
<li><a href="/miro/">Miro</a> &mdash; free plan for small teams</li>
</ul>
<!-- /wp:list -->

<!-- wp:heading {"level":2} -->
<h2>Want a Partner Discount?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>If you run a design tool and want to offer our readers an exclusive discount code, <a href="mailto:hello@thedesigntools.site">get in touch</a> &mdash; we publish a new discount roundup every month.</p>
<!-- /wp:paragraph -->

</div>
<!-- /wp:group -->
"""

resp = api_call("POST", "pages", {
    "title": "Deals",
    "slug": "deals",
    "content": deals_content,
    "status": "publish",
})
print("DEALS:", resp.get("id") if resp else resp, resp.get("link") if resp else "")
