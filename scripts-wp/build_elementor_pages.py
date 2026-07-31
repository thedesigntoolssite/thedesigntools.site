"""Convert the remaining pages to Elementor so every page is edited the same way.

Prose pages (About, Deals) keep their existing copy — it moves into a single
Text Editor widget you can edit visually. Pages with tool listings get the
matching native widget instead of a shortcode.
"""
import os, json, subprocess, tempfile, secrets, re

SITE = "https://thedesigntools.site"
USER = os.environ.get("WP_USER", "hello@thedesigntools.site")
PW = os.environ["WP_APP_PASSWORD"]


def eid():
    return secrets.token_hex(4)


def req(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{SITE}/wp-json/{path}", "-u", f"{USER}:{PW}"]
    fn = None
    if payload is not None:
        with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as f:
            json.dump(payload, f); fn = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fn}"]
    r = subprocess.run(args, capture_output=True, text=True)
    if fn: os.unlink(fn)
    try:
        return json.loads(r.stdout)
    except json.JSONDecodeError:
        return {"_raw": r.stdout[:300]}


def widget(wtype, settings=None, css_class=None):
    s = dict(settings or {})
    if css_class:
        s["_css_classes"] = css_class
    return {"id": eid(), "elType": "widget", "widgetType": wtype,
            "settings": s, "elements": [], "isInner": False}


def container(children):
    return {"id": eid(), "elType": "container",
            "settings": {"content_width": "boxed"},
            "elements": children, "isInner": False}


def slider(n):
    return {"unit": "px", "size": n, "sizes": []}


def hero(title, subtitle):
    return widget("tdt_hero", {"title": title, "subtitle": subtitle})


def get_page(slug):
    r = req("GET", f"wp/v2/pages?slug={slug}&status=publish,draft&context=edit")
    return r[0] if isinstance(r, list) and r else None


def strip_hero_block(html):
    """Drop the old hand-rolled hero markup — the Hero widget replaces it."""
    return re.sub(r'<div class="tdt-hero".*?</div>', '', html, flags=re.S)


# ------------------------------------------------------- /tools/ (directory)
p = get_page("tools")
if p:
    data = [
        container([ hero("Browse every tool",
                         "Search and filter the full directory by discipline and price.") ]),
        container([ widget("tdt_browse") ]),
    ]
    print("tools:", req("POST", f"tdt/v1/elementor/{p['id']}", {"data": data}))

# ------------------------------------------------------------------- /about/
p = get_page("about")
if p:
    body = strip_hero_block(p["content"]["rendered"])
    data = [
        container([ hero("About The Design Tools",
                         "Why this directory exists and how tools get chosen.") ]),
        container([ widget("text-editor", {"editor": body}, css_class="tdt-prose") ]),
    ]
    print("about:", req("POST", f"tdt/v1/elementor/{p['id']}", {"data": data}))

# ------------------------------------------------------------------- /deals/
p = get_page("deals")
if p:
    body = strip_hero_block(p["content"]["rendered"])
    data = [
        container([ hero("Deals & Free Tools",
                         "Free tiers, generous trials, and partner discounts.") ]),
        container([ widget("tdt_deals", {"limit": slider(6), "min_filled": slider(3)}) ]),
        container([ widget("text-editor", {"editor": body}, css_class="tdt-prose") ]),
    ]
    print("deals:", req("POST", f"tdt/v1/elementor/{p['id']}", {"data": data}))
