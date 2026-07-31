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
    try:
        result = subprocess.run(args, capture_output=True, text=True)
        try:
            return json.loads(result.stdout)
        except json.JSONDecodeError:
            print(f"ERROR non-JSON ({path}): {result.stdout[:800]}", file=sys.stderr)
            return None
    finally:
        if fname:
            os.unlink(fname)

CSS = """
:root{
  --ink:#14151A; --paper:#FFFFFF; --muted:#F5F3EE; --border:#E6E3DA;
  --accent:#2454FF; --accent-red:#E8402C; --accent-yellow:#C6870C; --accent-green:#2F6B4F; --accent-slate:#5B5F66;
  --sub:#5B5F66;
}
body, .wp-site-blocks, p, li, a, h1, h2, h3, h4 { font-family: "DMSans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
body{ background:var(--paper); }
a{ text-decoration:none; }

/* Header */
.site-header{ background:var(--paper) !important; border-bottom:1px solid var(--border); position:sticky; top:0; z-index:100; }
.tdt-header-inner{ max-width:1180px; margin:0 auto; padding:16px 24px; display:flex; align-items:center; justify-content:space-between; gap:20px; }
.tdt-logo{ font-weight:800; font-size:19px; letter-spacing:-0.02em; color:var(--ink) !important; white-space:nowrap; }
.tdt-logo b{ color:var(--accent); font-weight:800; }
.tdt-nav{ display:flex; gap:24px; align-items:center; flex-wrap:wrap; }
.tdt-nav a{ font-size:13.5px; font-weight:600; color:var(--ink) !important; opacity:0.72; transition:opacity .15s; }
.tdt-nav a:hover{ opacity:1; }
.tdt-nav a.tdt-cta{ background:var(--ink); color:#fff !important; padding:9px 18px; border-radius:999px; opacity:1; }
.tdt-nav a.tdt-cta:hover{ background:var(--accent); }

/* Hero */
.tdt-hero{ padding:100px 24px 64px; text-align:center; background:var(--muted); border-bottom:1px solid var(--border); }
.tdt-hero h1{ font-size:56px; font-weight:800; letter-spacing:-0.03em; line-height:1.06; margin:0 0 22px; color:var(--ink); }
.tdt-hero p{ font-size:19px; color:var(--sub); max-width:620px; margin:0 auto 8px; line-height:1.5; }
.tdt-hero .tdt-stats{ margin-top:32px; display:flex; gap:40px; justify-content:center; flex-wrap:wrap; }
.tdt-hero .tdt-stat b{ display:block; font-size:28px; font-weight:800; color:var(--ink); }
.tdt-hero .tdt-stat span{ font-size:12.5px; color:var(--sub); text-transform:uppercase; letter-spacing:0.05em; }

/* Sections */
.tdt-section{ max-width:1180px; margin:0 auto; padding:64px 24px 8px; }
.tdt-section-head{ display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:28px; gap:16px; flex-wrap:wrap; border-bottom:1px solid var(--border); padding-bottom:20px; }
.tdt-eyebrow{ display:flex; align-items:center; gap:8px; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--sub); margin-bottom:8px; }
.tdt-eyebrow .tdt-dot{ width:9px; height:9px; border-radius:3px; display:inline-block; }
.tdt-section-head h2{ font-size:26px; font-weight:800; letter-spacing:-0.02em; margin:0 0 4px; color:var(--ink); }
.tdt-section-head p{ color:var(--sub); font-size:14.5px; margin:0; }
.tdt-see-all{ font-size:13.5px; font-weight:700; color:var(--ink) !important; white-space:nowrap; border-bottom:2px solid var(--ink); padding-bottom:2px; }
.tdt-see-all:hover{ color:var(--accent) !important; border-color:var(--accent); }

/* Grid + Cards (used by Query Loop blocks) */
.tdt-grid{ display:grid !important; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:16px; }
.tdt-grid ul{ display:contents; list-style:none; margin:0; padding:0; }
.tdt-grid li{ list-style:none; display:contents; }
.tdt-card{ background:var(--paper); border:1px solid var(--border); border-radius:16px; padding:22px; transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease; }
.tdt-card:hover{ transform:translateY(-3px); box-shadow:0 12px 26px rgba(20,21,26,0.08); border-color:var(--ink); }
.tdt-badge{ display:inline-block; width:10px; height:10px; border-radius:3px; margin-bottom:14px; }
.tdt-card h3, .tdt-card h3 a{ font-size:16.5px !important; font-weight:700 !important; margin:0 0 8px !important; letter-spacing:-0.01em; color:var(--ink) !important; line-height:1.3; }
.tdt-card .wp-block-post-excerpt{ font-size:13px !important; color:var(--sub) !important; margin:0 0 14px !important; line-height:1.55; }
.tdt-card .wp-block-post-excerpt p{ margin:0; font-size:13px; color:var(--sub); }
.tdt-card .wp-block-read-more{ font-size:12px !important; font-weight:700 !important; color:var(--ink) !important; text-transform:uppercase; letter-spacing:0.03em; }
.tdt-card:hover .wp-block-read-more{ color:var(--accent) !important; }

.cat-digital .tdt-badge{ background:var(--accent); }
.cat-graphic .tdt-badge{ background:var(--accent-red); }
.cat-physical .tdt-badge{ background:var(--accent-yellow); }
.cat-architecture .tdt-badge{ background:var(--accent-green); }
.cat-cross .tdt-badge{ background:var(--accent-slate); }
.tdt-eyebrow.cat-digital .tdt-dot{ background:var(--accent); }
.tdt-eyebrow.cat-graphic .tdt-dot{ background:var(--accent-red); }
.tdt-eyebrow.cat-physical .tdt-dot{ background:var(--accent-yellow); }
.tdt-eyebrow.cat-architecture .tdt-dot{ background:var(--accent-green); }
.tdt-eyebrow.cat-cross .tdt-dot{ background:var(--accent-slate); }

/* CTA band */
.tdt-cta-band{ background:var(--ink); color:#fff; text-align:center; padding:76px 24px; margin-top:72px; }
.tdt-cta-band h2{ font-size:32px; font-weight:800; margin:0 0 14px; color:#fff; }
.tdt-cta-band p{ color:#C7C9CE; max-width:520px; margin:0 auto; font-size:15.5px; }

/* Footer */
.site-footer{ background:var(--ink) !important; }
.tdt-footer-inner{ max-width:1180px; margin:0 auto; padding:64px 24px 32px; display:grid; grid-template-columns:1.4fr 1fr 1fr 1fr; gap:32px; }
.tdt-footer-col .tdt-footer-logo{ font-weight:800; font-size:17px; color:#fff; margin-bottom:10px; }
.tdt-footer-col p{ color:#9AA0A6; font-size:13.5px; line-height:1.6; margin:0; }
.tdt-footer-col h3{ font-size:12px; text-transform:uppercase; letter-spacing:0.06em; color:#9AA0A6; font-weight:700; margin:0 0 14px; }
.tdt-footer-col a{ display:block; color:#E5E6E8 !important; font-size:13.5px; margin-bottom:10px; opacity:0.9; }
.tdt-footer-col a:hover{ opacity:1; color:var(--accent) !important; }
.tdt-footer-bottom{ border-top:1px solid #2A2B31; padding:22px 24px; text-align:center; color:#7A7E85; font-size:12.5px; }

/* Tool detail pages: post content styling */
.wp-block-post-content{ max-width:760px; margin:0 auto; }
.wp-block-post-content h3{ font-size:20px; font-weight:800; letter-spacing:-0.01em; margin-top:36px; }
.wp-block-post-content ul{ padding-left:20px; }
.wp-block-post-content li{ margin-bottom:6px; color:var(--ink); }
.wp-block-post-content p{ color:#2A2C31; line-height:1.65; }
.wp-block-button__link{ border-radius:999px !important; font-weight:700 !important; background:var(--ink) !important; padding:14px 28px !important; }
.wp-block-button__link:hover{ background:var(--accent) !important; }
.hostinger-ai-page-title{ font-weight:800 !important; letter-spacing:-0.02em !important; }

@media(max-width:782px){
  .tdt-hero h1{ font-size:34px; }
  .tdt-nav{ gap:12px; }
  .tdt-footer-inner{ grid-template-columns:1fr 1fr; }
}
"""

def style_block():
    return f"<!-- wp:html --><style>{CSS}</style><!-- /wp:html -->\n"

# ---------- HEADER ----------
header_html = """<!-- wp:html -->
<header class="tdt-header">
  <div class="tdt-header-inner">
    <a href="/" class="tdt-logo">the<b>design</b>tools</a>
    <nav class="tdt-nav">
      <a href="/category/digital-product-design/">Digital</a>
      <a href="/category/graphic-design/">Graphic</a>
      <a href="/category/physical-product-design/">Physical</a>
      <a href="/category/architecture/">Architecture</a>
      <a href="/category/cross-discipline-workflow/">Workflow</a>
      <a href="/about/">About</a>
      <a href="/deals/" class="tdt-cta">Deals</a>
    </nav>
  </div>
</header>
<!-- /wp:html -->
"""

header_content = style_block() + header_html

resp = api_call("POST", "template-parts/hostinger-ai-theme%2F%2Fheader", {"content": header_content})
print("HEADER:", "OK" if resp and resp.get("id") else resp)

# ---------- FOOTER ----------
footer_html = """<!-- wp:html -->
<footer class="tdt-footer">
  <div class="tdt-footer-inner">
    <div class="tdt-footer-col">
      <div class="tdt-footer-logo">the design tools</div>
      <p>Every tool. Every discipline. One place. The definitive, weekly-updated directory for Product Designers, Graphic Designers, Industrial Designers, Architects, and Creative Directors.</p>
    </div>
    <div class="tdt-footer-col">
      <h3>Disciplines</h3>
      <a href="/category/digital-product-design/">Digital Product Design</a>
      <a href="/category/graphic-design/">Graphic Design</a>
      <a href="/category/physical-product-design/">Physical Product Design</a>
      <a href="/category/architecture/">Architecture</a>
      <a href="/category/cross-discipline-workflow/">Cross-Discipline</a>
    </div>
    <div class="tdt-footer-col">
      <h3>Company</h3>
      <a href="/about/">About</a>
      <a href="/deals/">Deals &amp; Discounts</a>
      <a href="mailto:hello@thedesigntools.site">Contact</a>
    </div>
    <div class="tdt-footer-col">
      <h3>Follow</h3>
      <a href="https://twitter.com" target="_blank" rel="noopener">Twitter / X</a>
      <a href="https://instagram.com" target="_blank" rel="noopener">Instagram</a>
      <a href="https://www.pinterest.com" target="_blank" rel="noopener">Pinterest</a>
    </div>
  </div>
  <div class="tdt-footer-bottom">&copy; 2026 The Design Tools. All rights reserved.</div>
</footer>
<!-- /wp:html -->
"""

resp = api_call("POST", "template-parts/hostinger-ai-theme%2F%2Ffooter", {"content": footer_html})
print("FOOTER:", "OK" if resp and resp.get("id") else resp)

# ---------- HOMEPAGE ----------
CAT = {
    "Digital Product Design": (2, "cat-digital", "digital-product-design"),
    "Graphic Design": (3, "cat-graphic", "graphic-design"),
    "Physical Product Design": (4, "cat-physical", "physical-product-design"),
    "Architecture": (5, "cat-architecture", "architecture"),
    "Cross-Discipline & Workflow": (6, "cat-cross", "cross-discipline-workflow"),
}
blurbs = {
    "Digital Product Design": "UX/UI, wireframing, prototyping, and design systems for product teams.",
    "Graphic Design": "Vector, raster, typography, motion, and visual communication tools.",
    "Physical Product Design": "3D CAD, rendering, prototyping, materials, and manufacturing.",
    "Architecture": "BIM, parametric design, rendering, and spatial design software.",
    "Cross-Discipline & Workflow": "Project management, collaboration, and productivity for every creative.",
}

def section(name, cat_id, cat_class, slug, blurb):
    return f"""<!-- wp:group {{"className":"tdt-section"}} -->
<div class="wp-block-group tdt-section">
<!-- wp:html --><div class="tdt-section-head"><div><div class="tdt-eyebrow {cat_class}"><span class="tdt-dot"></span>{name}</div><h2>{name}</h2><p>{blurb}</p></div><a class="tdt-see-all" href="/category/{slug}/">See all &rarr;</a></div><!-- /wp:html -->

<!-- wp:query {{"query":{{"perPage":8,"pages":0,"offset":0,"postType":"post","order":"asc","orderBy":"title","author":"","search":"","exclude":[],"sticky":"","inherit":false,"taxQuery":{{"category":[{cat_id}]}}}},"className":"tdt-grid"}} -->
<div class="wp-block-query tdt-grid">
<!-- wp:post-template -->
<!-- wp:group {{"className":"tdt-card {cat_class}"}} -->
<div class="wp-block-group tdt-card {cat_class}">
<!-- wp:html --><span class="tdt-badge"></span><!-- /wp:html -->
<!-- wp:post-title {{"level":3,"isLink":true}} /-->
<!-- wp:post-excerpt {{"excerptLength":14}} /-->
<!-- wp:read-more {{"content":"View tool →"}} /-->
</div>
<!-- /wp:group -->
<!-- /wp:post-template -->
</div>
<!-- /wp:query -->
</div>
<!-- /wp:group -->
"""

hero = """<!-- wp:html -->
<div class="tdt-hero">
  <h1>Every tool.<br>Every discipline.<br>One place.</h1>
  <p>The definitive, weekly-updated directory of tools for Product Designers, Graphic Designers, Industrial Designers, Architects, and Creative Directors.</p>
  <p>We curate the best software, exclusive discount codes, and honest reviews so you don't have to hunt for them.</p>
  <div class="tdt-stats">
    <div class="tdt-stat"><b>120+</b><span>Tools Curated</span></div>
    <div class="tdt-stat"><b>5</b><span>Disciplines</span></div>
    <div class="tdt-stat"><b>Weekly</b><span>New Additions</span></div>
  </div>
</div>
<!-- /wp:html -->
"""

cta_band = """<!-- wp:html -->
<div class="tdt-cta-band">
  <h2>Never miss a new tool or discount code</h2>
  <p>Subscribe for weekly roundups, deep-dive comparisons, and exclusive discounts across every design discipline.</p>
</div>
<!-- /wp:html -->
"""

content = hero
for name, (cat_id, cat_class, slug) in CAT.items():
    content += section(name, cat_id, cat_class, slug, blurbs[name])
content += cta_band

resp = api_call("POST", "pages/34", {"content": content})
print("HOMEPAGE:", "OK" if resp and resp.get("id") else resp)
