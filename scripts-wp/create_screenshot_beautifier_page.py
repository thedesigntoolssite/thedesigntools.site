"""Create the /screenshot-beautifier/ page and its directory entry for the
new Screenshot Beautifier tool (WEB TOOLS/screenshot-beautifier).

Both are created as DRAFTS, not published — the WordPress plugin
(wordpress/screenshot-beautifier-wp.zip) has not been installed yet. Publish
both manually in wp-admin once:
  1. The plugin is uploaded (Plugins -> Add New -> Upload -> screenshot-beautifier-wp.zip)
     and activated.
  2. You've checked the page and it looks right — the tool renders inside an
     iframe pointing at the plugin's own dist/ folder, so if you see a blank
     iframe, re-check the zip uploaded with assets/ intact (see
     WORD-PRESS-INTEGRATION.md in the tool's own folder).

Run with:
    export WP_USER='tdt-editorial'
    export WP_APP_PASSWORD='<the tdt-editorial application password>'
    python3 create_screenshot_beautifier_page.py
"""
import os, json, subprocess, tempfile

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"

GRAPHIC_DESIGN = 50
GRAPHIC_DESIGNER, FREELANCER = 84, 83

PAGE_CONTENT = (
    "<div class=\"tdt-hero-wrap\"><div class=\"tdt-hero\">"
    "<span class=\"tdt-pill tdt-pill--live\"><span class=\"tdt-pill__dot\"></span>"
    "No account, nothing uploaded</span>"
    "<h1>Screenshot Beautifier</h1>"
    "<p class=\"tdt-hero__lede\">Frame it, tilt it, background it, export it. "
    "Every screenshot stays in your browser.</p>"
    "</div></div>\n"
    "<div class=\"tdt-wide-embed\">[screenshot_beautifier height=\"900\"]</div>\n"
    "<p>Nothing you upload is sent anywhere &mdash; every frame, background and "
    "export happens entirely in your browser. Built on the MIT-licensed "
    "<a href=\"https://github.com/taqui-786/snapgroove\" target=\"_blank\" "
    "rel=\"noopener\">Snapgroove</a> project, with full attribution in the "
    "app's About modal.</p>"
)

TOOL = {
    'title': 'Screenshot Beautifier',
    'slug': 'screenshot-beautifier',
    'page': '/screenshot-beautifier/',
    'summary': 'A privacy-first, browser-based screenshot beautifier — device '
               'frames, backgrounds, 3D tilt, annotations and watermarks, with '
               'nothing ever leaving your browser. Built and hosted by us.',
    'why': 'A raw screenshot rarely looks presentable for a portfolio, App '
           'Store listing or social post on its own. Most tools that fix '
           'that either want an account or upload your image to a server '
           'first — this one does the whole thing client-side, with zero '
           'network requests at runtime.',
    'strengths': 'Free with no account, runs entirely in your browser. Five '
                 'device frame styles, a background engine with gradients, '
                 'meshes and custom images, 3D perspective tilt, text/arrow/'
                 'redaction annotations, one-click colour-matched "Magic '
                 'Beautify," and export to PNG, WebP, SVG or clipboard.',
    'drawbacks': 'Built on the MIT-licensed core of an existing open-source '
                 'project (Snapgroove) rather than written from scratch — '
                 'full attribution is in the app\'s own About modal. Large '
                 'export resolutions can be slow on older devices since '
                 'everything renders client-side.',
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
    existing_page = call("GET", "/pages?slug=screenshot-beautifier&status=publish,draft,private")
    if isinstance(existing_page, list) and existing_page:
        print(f"Page already exists: id={existing_page[0]['id']} (status={existing_page[0]['status']})")
    else:
        page = call("POST", "/pages", {
            "title": "Screenshot Beautifier",
            "slug": "screenshot-beautifier",
            "status": "draft",
            "content": PAGE_CONTENT,
            "excerpt": "A privacy-first browser screenshot beautifier — device frames, "
                       "backgrounds and 3D tilt, nothing uploaded to a server.",
        })
        pid = page.get("id")
        if not pid:
            print("FAIL create page:", json.dumps(page)[:300])
        else:
            print(f"OK page id={pid} (draft) -> preview once published: https://thedesigntools.site/screenshot-beautifier/")

    res = call("POST", "/tools", {"title": TOOL['title'], "status": "draft", "slug": TOOL['slug']})
    tid = res.get("id")
    if not tid:
        print(f"FAIL create tool: {json.dumps(res)[:300]}")
        raise SystemExit(1)

    upd = call("POST", f"/tools/{tid}", {
        "status": "draft",
        "tool_category": [GRAPHIC_DESIGN],
        "tool_persona": [GRAPHIC_DESIGNER, FREELANCER],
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
    print("is installed and activated, and you've confirmed the tool renders.")
