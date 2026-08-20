"""Create the /whiteboard/ page and its directory entry for the new TDT
Whiteboard tool (WEB TOOLS/tldraw-wp).

Both are created as DRAFTS, not published. That's deliberate: the tldraw SDK
requires a license key for production use on an ad-supported site, and the
WordPress plugin itself (wordpress/tdt-whiteboard.zip) has not been installed
yet either. Publish both manually in wp-admin once:
  1. The plugin is uploaded (Plugins -> Add New -> Upload -> tdt-whiteboard.zip)
     and activated.
  2. A tldraw license key is set (wp-config.php TDT_WHITEBOARD_LICENSE_KEY,
     or add license="tldraw-..." to the shortcode below in the page content).
  3. You've checked the page and it looks right.

Run with:
    export WP_USER='tdt-editorial'
    export WP_APP_PASSWORD='<the tdt-editorial application password>'
    python3 create_whiteboard_page.py
"""
import os, json, subprocess, tempfile

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"

CROSS_DISCIPLINE_WORKFLOW = 48
FREELANCER, GRAPHIC_DESIGNER, PRODUCT_DESIGNER, STUDENT = 83, 84, 87, 88

PAGE_CONTENT = (
    "<div class=\"tdt-hero-wrap\"><div class=\"tdt-hero\">"
    "<span class=\"tdt-pill tdt-pill--live\"><span class=\"tdt-pill__dot\"></span>"
    "No account, nothing saved to a server</span>"
    "<h1>Whiteboard</h1>"
    "<p class=\"tdt-hero__lede\">Sketch, diagram and take notes on a private canvas. "
    "Nothing you draw ever leaves your browser.</p>"
    "</div></div>\n"
    "[tdt_whiteboard height=\"720px\" name=\"Whiteboard\"]\n"
    "<p>Your drawing is saved automatically to this browser only, using localStorage "
    "&mdash; not to any server. Export as PNG or a backup file from the More menu "
    "before switching devices or clearing your browser data, since neither we nor "
    "you can recover it otherwise.</p>"
)

TOOL = {
    'title': 'Whiteboard',
    'slug': 'whiteboard',
    'page': '/whiteboard/',
    'summary': 'A private browser-based whiteboard powered by the tldraw SDK '
               '— sketch, diagram and take notes with nothing saved to a '
               'server. Built and hosted by us.',
    'why': 'Most free whiteboards either want an account or sync your drawing to '
           'a server you do not control. This one does neither: every canvas '
           'lives only in your own browser storage, so there is nothing to sign '
           'into and nothing of yours sitting on our servers.',
    'strengths': 'Free with no account, runs entirely in your browser. Full '
                 'sketching and diagramming toolkit — shapes, arrows, text, '
                 'freehand drawing — PNG export, and light/dark theming that '
                 'matches the rest of the site.',
    'drawbacks': 'No multiplayer or real-time collaboration — each visitor '
                 'gets a private canvas, not a shared one. Nothing is backed up '
                 'automatically: clearing your browser storage or switching '
                 'devices loses the drawing unless you export it first. Built on '
                 'a licensed third-party SDK (tldraw), not something we wrote '
                 'ourselves end-to-end.',
}


def call(method, path, payload=None, timeout="60"):
    args = ["curl", "-s", "-X", method, API + path, "-u", f"{U}:{P}", "--max-time", timeout]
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
        return {"_raw": r.stdout[:300]}


if __name__ == "__main__":
    existing_page = call("GET", "/pages?slug=whiteboard&status=publish,draft,private")
    if isinstance(existing_page, list) and existing_page:
        print(f"Page already exists: id={existing_page[0]['id']} (status={existing_page[0]['status']})")
    else:
        page = call("POST", "/pages", {
            "title": "Whiteboard",
            "slug": "whiteboard",
            "status": "draft",
            "content": PAGE_CONTENT,
            "excerpt": "A private, no-signup browser whiteboard for sketching and "
                       "diagrams. Nothing is saved to a server.",
        })
        pid = page.get("id")
        if not pid:
            print("FAIL create page:", json.dumps(page)[:300])
        else:
            print(f"OK page id={pid} (draft) -> preview once published: https://thedesigntools.site/whiteboard/")

    res = call("POST", "/tools", {"title": TOOL['title'], "status": "draft", "slug": TOOL['slug']})
    tid = res.get("id")
    if not tid:
        print(f"FAIL create tool: {json.dumps(res)[:300]}")
        raise SystemExit(1)

    upd = call("POST", f"/tools/{tid}", {
        "status": "draft",
        "tool_category": [CROSS_DISCIPLINE_WORKFLOW],
        "tool_persona": [FREELANCER, GRAPHIC_DESIGNER, PRODUCT_DESIGNER, STUDENT],
        "meta": {
            "tool_summary": TOOL['summary'],
            "tool_why": TOOL['why'],
            "tool_strengths": TOOL['strengths'],
            "tool_drawbacks": TOOL['drawbacks'],
            "tool_price": "Free",
            "tool_pricing_model": "free",
            "tool_url": "https://thedesigntools.site" + TOOL['page'],
            "tool_open_source": False,
            "tool_platforms": "Browser",
            "tool_no_signup": True,
            "tool_in_house": True,
        },
    })
    ok = upd.get("id") == tid
    print(f"{'OK ' if ok else 'WARN'} tool id={tid} (draft) -> {TOOL['page']}")
    print("\nBoth created as DRAFTS. Publish from wp-admin only after the plugin")
    print("is installed, activated, and a tldraw license key is set.")
