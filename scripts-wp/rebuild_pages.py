import os, json, subprocess, sys, tempfile

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
PW = os.environ["WP_APP_PASSWORD"]


def api(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{API}/{path}", "-u", f"{USER}:{PW}"]
    fn = None
    if payload is not None:
        with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as f:
            json.dump(payload, f); fn = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fn}"]
    r = subprocess.run(args, capture_output=True, text=True)
    if fn: os.unlink(fn)
    try: return json.loads(r.stdout)
    except json.JSONDecodeError: return {"_raw": r.stdout[:400]}


def html(s):
    return "<!-- wp:html -->\n" + s + "\n<!-- /wp:html -->\n"


def sc(s):
    return "<!-- wp:shortcode -->\n" + s + "\n<!-- /wp:shortcode -->\n"


DISCIPLINES = [
    ("digital-product-design", "Digital Product Design",
     "UX/UI, wireframing, prototyping, and design systems for product teams."),
    ("graphic-design", "Graphic Design",
     "Vector, raster, typography, motion, and visual communication."),
    ("physical-product-design", "Physical Product Design",
     "3D CAD, rendering, prototyping, materials, and manufacturing."),
    ("architecture", "Architecture",
     "BIM, parametric design, rendering, and spatial design software."),
    ("cross-discipline-workflow", "Cross-Discipline & Workflow",
     "Project management, collaboration, and productivity for every creative."),
]

# ------------------------------------------------------------------ homepage
home = html(
    '<div class="tdt-hero">'
    '<h1>Every tool.<br>Every discipline.<br>One place.</h1>'
    '<p class="tdt-hero__lede">A hand-curated directory of design tools for product designers, '
    'graphic designers, industrial designers, architects, and creative directors.</p>'
    '</div>'
)
home += sc("[tool_stats]")

for slug, name, blurb in DISCIPLINES:
    home += '<!-- wp:group {"className":"tdt-section"} -->\n<div class="wp-block-group tdt-section">\n'
    home += html(
        f'<div class="tdt-section-head"><div><h2>{name}</h2><p>{blurb}</p></div>'
        f'<a class="tdt-see-all" href="/discipline/{slug}/">See all &rarr;</a></div>'
    )
    home += sc(f'[tools_grid discipline="{slug}" limit="8"]')
    home += '</div>\n<!-- /wp:group -->\n'

home += html(
    '<div class="tdt-cta-band"><h2>Never miss a new tool</h2>'
    '<p>Weekly roundups, deep-dive comparisons, and exclusive discounts '
    'across every design discipline.</p></div>'
)

r = api("POST", "pages/34", {"content": home, "title": "Home"})
print("Homepage:", r.get("id"), r.get("link"))

# ------------------------------------------------------------ browse page
browse = html(
    '<div class="tdt-hero" style="padding-bottom:0">'
    '<h1 style="font-size:clamp(32px,4.5vw,46px)">Browse all tools</h1>'
    '<p class="tdt-hero__lede">Search and filter the full directory by discipline and price.</p>'
    '</div>'
)
browse += sc("[tools_browse]")

existing = api("GET", "pages?slug=tools&status=publish,draft")
if isinstance(existing, list) and existing:
    r = api("POST", f"pages/{existing[0]['id']}", {"content": browse})
else:
    r = api("POST", "pages", {
        "title": "All Tools", "slug": "tools", "content": browse, "status": "publish"})
print("Browse:", r.get("id"), r.get("link"))
