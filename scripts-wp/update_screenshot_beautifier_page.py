"""Update the already-published /screenshot-beautifier/ page: wraps the
iframe in .tdt-wide-embed so it escapes the theme's 700px content cap on
desktop (same bug/fix as the CMF and invoice tool shells earlier), and bumps
the iframe height from 820 to 900.

Requires snippet 9 (snippet_css_v2.php, adds the .tdt-wide-embed rule) to
already be deployed.

Run with:
    export WP_USER='tdt-editorial'
    export WP_APP_PASSWORD='<the tdt-editorial application password>'
    python3 update_screenshot_beautifier_page.py
"""
import os, json, subprocess, tempfile

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"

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
    existing = call("GET", "/pages?slug=screenshot-beautifier&status=publish,draft,private")
    if not isinstance(existing, list) or not existing:
        print("FAIL: page not found. Did you mean to run create_screenshot_beautifier_page.py instead?")
        raise SystemExit(1)

    pid = existing[0]["id"]
    res = call("POST", f"/pages/{pid}", {"content": PAGE_CONTENT})
    ok = res.get("id") == pid
    print(f"{'OK' if ok else 'FAIL'} updated page id={pid} -> {res.get('link', '')}")
