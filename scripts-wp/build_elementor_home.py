"""Rebuild the homepage as a native Elementor layout.

Every block becomes a real Elementor widget with visual controls — no
shortcodes anywhere in the editor. Spacing lives in each container's
padding settings so it is adjustable from the Elementor panel.
"""
import os, json, subprocess, tempfile, secrets

SITE = "https://thedesigntools.site"
USER = os.environ.get("WP_USER", "hello@thedesigntools.site")
PW = os.environ["WP_APP_PASSWORD"]
HOME_ID = 34


def eid():
    return secrets.token_hex(4)


def post(path, payload):
    with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as f:
        json.dump(payload, f); fn = f.name
    r = subprocess.run(
        ["curl", "-s", "-X", "POST", f"{SITE}/wp-json/{path}", "-u", f"{USER}:{PW}",
         "-H", "Content-Type: application/json", "-d", f"@{fn}"],
        capture_output=True, text=True)
    os.unlink(fn)
    try:
        return json.loads(r.stdout)
    except json.JSONDecodeError:
        return {"_raw": r.stdout[:400]}


def slider(n):
    return {"unit": "px", "size": n, "sizes": []}


def pad(top, side, bottom=0):
    return {"unit": "px", "top": str(top), "right": str(side),
            "bottom": str(bottom), "left": str(side), "isLinked": False}


def widget(wtype, settings=None, css_class=None):
    s = dict(settings or {})
    if css_class:
        s["_css_classes"] = css_class
    return {
        "id": eid(), "elType": "widget", "widgetType": wtype,
        "settings": s, "elements": [], "isInner": False,
    }


def container(children, top=72, side=32, bottom=0, css_class=None):
    """A full-width section. Vertical padding is editable in Elementor;
    horizontal padding keeps every section on the same gutter."""
    s = {
        "content_width": "boxed",
        "padding": pad(top, side, bottom),
        "padding_tablet": pad(int(top * 0.72), 20, int(bottom * 0.72)),
        "padding_mobile": pad(int(top * 0.6), 16, int(bottom * 0.6)),
    }
    if css_class:
        s["_css_classes"] = css_class
    return {
        "id": eid(), "elType": "container", "settings": s,
        "elements": children, "isInner": False,
    }


def heading(title, subtitle="", link_text="", link_url=""):
    return widget("tdt_section_heading", {
        "title": title,
        "subtitle": subtitle,
        "link_text": link_text,
        "link_url": {"url": link_url, "is_external": "", "nofollow": ""},
    })


# --------------------------------------------------------------- the page
data = [

    # 1. Hero — our own widget so the styling is guaranteed and the headline
    #    stays a plain multi-line text field in the editor.
    container([
        widget("tdt_hero", {
            "title": "Every tool.\nEvery discipline.\nOne place.",
            "subtitle": "A hand-curated directory of design tools for product designers, "
                        "graphic designers, industrial designers, architects, and creative directors.",
        }),
    ]),

    # 2. Live counts
    container([ widget("tdt_stats") ], top=8, bottom=0),

    # 3. Discipline picker — wayfinding
    container([
        heading("Find your discipline",
                "Jump straight to your field — no scrolling past what you don't need."),
        widget("tdt_discipline_picker"),
    ], top=56),

    # 4. Essential AI — timely hook, highest search intent
    container([
        heading("Essential AI Tools",
                "The AI tools actually worth paying for right now.",
                "See all", "/discipline/ai-vibe-coding/"),
        widget("tdt_curated", {
            "which": "show_essential_ai",
            "limit": slider(6),
            "min_filled": slider(0),
        }),
    ], top=72),

    # 5. Featured — editorial trust, no money involved
    container([
        heading("Featured Design Tools",
                "Our current favourites, hand-picked by the team.",
                "Browse all tools", "/tools/"),
        widget("tdt_curated", {
            "which": "show_featured",
            "limit": slider(6),
            "min_filled": slider(0),
        }),
    ], top=72),

    # 6. Partner picks — revenue, placed after trust is established
    container([
        heading("Top Partner Picks *",
                "Sponsored placements. We only take partners we would recommend anyway."),
        widget("tdt_curated", {
            "which": "show_partner_pick",
            "limit": slider(6),
            "min_filled": slider(3),
        }),
    ], top=72),

    # 7. Discounts
    container([
        heading("Handpicked Partner Discounts *",
                "Exclusive codes negotiated for readers."),
        widget("tdt_deals", {"limit": slider(6), "min_filled": slider(3)}),
    ], top=72),

    # 8. Newsletter
    container([
        widget("tdt_newsletter", {
            "title": "Never miss a new tool",
            "note": "Weekly roundups, deep-dive comparisons, and exclusive discounts "
                    "across every design discipline.",
        }),
    ], top=40, bottom=72),
]

r = post(f"tdt/v1/elementor/{HOME_ID}", {"data": data})
print("Elementor homepage written:", r)
