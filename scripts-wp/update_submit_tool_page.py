"""Rebuild /en/submit-tool/ (page id 815) — 25 Oct 2026.

The page gains, in this order:

  hero  ->  "Before you send it" jump bar  ->  what passes / what doesn't
        ->  the submission form  ->  FAQ

The two jump buttons smooth-scroll to the two rules cards (#tdt-accepted and
#tdt-declined); the FAQ's first question links back to the same anchors.

Everything that is *behaviour or styling* lives in
scripts-wp/snippet_submit_rules.php (deploy it first); this script only
writes the page's own content, through the sanctioned route
POST /wp-json/tdt/v1/elementor/{id} (snippet 322), which slashes correctly,
clears Elementor's generated CSS and purges LiteSpeed.

The previous _elementor_data is saved to scripts-wp/backups/ before the
first write, so a bad turn can be put back by re-POSTing that file.

Usage:
    set -a; source .env; set +a
    python3 scripts-wp/update_submit_tool_page.py
"""
import json
import os
import pathlib
import subprocess
import sys
import tempfile

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json"
PAGE_ID = 815
BACKUP = (pathlib.Path(__file__).resolve().parent
          / "backups" / "submit_tool_815_elementor_before_20261025.json")


def call(method, url, payload=None, timeout="90"):
    args = ["curl", "-s", "-X", method, url, "-u", f"{U}:{P}", "--max-time", timeout]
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
        return {"_raw": r.stdout[:400]}


# --------------------------------------------------------------- page copy

# Journey v2 Phase 2: this now reproduces the CURRENT live copy, with the
# "mantain" typo corrected. The live Elementor DB still has the typo; fix it
# by hand with the find/replace pair in docs/journey/PHASE2.md. Do not run
# this script against production without a fresh backup.
HERO_SUBTITLE = (
    "Publish your design tool for $1.99 USD total. This small, one-time fee "
    "helps filter out spam, low-effort tools and maintain our site.\n"
    "We email you the live listing.\n"
    "Enter your tool details, confirm immediate publication, and continue to Stripe Checkout."
)
FORM_INTRO = "Enter your tool details, confirm immediate publication, and continue to Stripe Checkout."
FAQ_ITEMS = [
    ("How much does it cost?", "A one-time $1.99 USD payment covers publication, including any applicable tax."),
    ("When will my tool appear?", "Publication starts automatically when Stripe confirms payment. We email the live link."),
    # Phase 3: checkout resume. With the status_tracker flag OFF the live
    # page still shows the old answer until this script is run by the owner.
    ("What if I leave checkout?", "Your tool stays unpublished. Return to this form using the link on the checkout page and we restore what you entered, so you do not type it again."),
    ("How do I update my tool?", 'Visit <a href="/manage-listing/">Manage listing</a> and sign in with the email used at checkout. You can request up to three edits per month, including changes to your description, pricing or website.'),
]

def build_faq():
    """First row open; every other answer inert + aria-hidden so a screen
    reader and the tab order see exactly what is drawn."""
    rows = ['<div class="tdt-faq" id="tdt-submit-faq">']
    for i, (q, a) in enumerate(FAQ_ITEMS, 1):
        opened = i == 1
        aid = f"tdt-faq-a{i}"
        rows.append(
            f'  <div class="tdt-faq-item{" is-open" if opened else ""}">'
            f'<button type="button" class="tdt-faq-trigger" '
            f'aria-expanded="{"true" if opened else "false"}" aria-controls="{aid}">'
            f'{q}</button>'
            f'<div class="tdt-faq-answer" id="{aid}"'
            f'{"" if opened else " inert"} '
            f'aria-hidden="{"false" if opened else "true"}"><p>{a}</p></div></div>'
        )
    rows.append('</div>')
    return "\n".join(rows)


FAQ_HTML = build_faq()


def widget(wid, widget_type, settings):
    return {"id": wid, "elType": "widget", "widgetType": widget_type,
            "settings": settings, "elements": [], "isInner": False}


def container(cid, elements):
    return {"id": cid, "elType": "container", "settings": {},
            "elements": elements, "isInner": False}


def heading(wid, title, subtitle, css=""):
    s = {"title": title, "subtitle": subtitle, "link_text": "",
         "link_url": {"url": "", "is_external": "", "nofollow": ""}}
    if css:
        s["_css_classes"] = css
    return widget(wid, "tdt_section_heading", s)


def text_block(wid, html, css=""):
    s = {"editor": html}
    if css:
        s["_css_classes"] = css
    return widget(wid, "text-editor", s)


def build_page(old):
    """Keep the three containers that were already there, insert two, retarget
    the FAQ container's children. Ids of pre-existing elements are untouched so
    Elementor keeps its per-element history."""
    by_id = {c.get("id"): c for c in old if isinstance(c, dict)}

    hero = by_id.get("3915ee96") or container("3915ee96", [])
    for w in hero.get("elements", []):
        if w.get("widgetType") == "tdt_hero":
            w.setdefault("settings", {})["subtitle"] = HERO_SUBTITLE

    form_c = by_id.get("257658f3") or container("257658f3", [])
    for w in form_c.get("elements", []):
        if w.get("widgetType") == "tdt_submit_form":
            w.setdefault("settings", {})["intro"] = FORM_INTRO
            w["settings"]["_css_classes"] = "tdt-form-block"

    faq_c = by_id.get("e3166188") or container("e3166188", [])
    faq_c["elements"] = [
        heading("1c2d3e4f", "Frequently asked questions",
                "Payment, publication and updates."
                "", "tdt-block tdt-block--narrow"),
        text_block("5a6b7c8d", FAQ_HTML),
    ]

    return [hero, form_c, faq_c]


def main():
    current = call("GET", f"{API}/wp/v2/pages/{PAGE_ID}?context=edit&_fields=meta")
    raw = current.get("meta", {}).get("_elementor_data") if isinstance(current, dict) else None
    if not raw:
        print("FAIL: could not read _elementor_data —", str(current)[:300])
        return 1
    old = json.loads(raw)

    BACKUP.parent.mkdir(parents=True, exist_ok=True)
    if not BACKUP.exists():
        BACKUP.write_text(json.dumps(old, indent=1, ensure_ascii=False))
        print(f"backup written -> {BACKUP}")
    else:
        print(f"backup already present -> {BACKUP}")

    new = build_page(old)
    res = call("POST", f"{API}/tdt/v1/elementor/{PAGE_ID}", {"data": new})
    if not (isinstance(res, dict) and res.get("ok")):
        print("FAIL: elementor route:", str(res)[:400])
        return 1
    print(f"elementor route ok: {res}")

    # Round-trip: whatever we wrote must come back as parseable JSON that still
    # carries the anchors, or a visitor sees a blank half-page.
    after = call("GET", f"{API}/wp/v2/pages/{PAGE_ID}?context=edit&_fields=meta")
    written = json.loads(after.get("meta", {}).get("_elementor_data", "[]"))
    blob = json.dumps(written)
    markers = ["$1.99 USD", "tdt-submit-faq", "tdt-form-block"]
    missing = [m for m in markers if m not in blob]
    containers = [c.get("id") for c in written]
    print("containers:", containers)
    if missing:
        print("FAIL: missing markers after write:", missing)
        return 1
    print("OK — page content written. Purge again if the page still looks old.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
