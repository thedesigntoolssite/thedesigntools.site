"""Create the /no-signup/ landing page — mirrors /open-source/'s structure
(hero, stat bar, explainer, then the full filtered browse grid) but built as
plain WP Page content (shortcodes only, no Elementor), since the shortcode
CSS classes (tdt-hero, tdt-oss-stats, tdt-section-head...) are global styles
in snippet_css_v2.php, not scoped to any Elementor widget.

Requires snippets 7 (tools_browse no_signup lock + the three new shortcodes)
and 10 (SEO title branch for is_page('no-signup')) to already be deployed.

Run with:
    export WP_USER='tdt-editorial'
    export WP_APP_PASSWORD='<the tdt-editorial application password>'
    python3 create_no_signup_page.py
"""
import os, json, subprocess, tempfile

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"

CONTENT = (
    "[no_signup_hero]\n"
    "[no_signup_stats]\n"
    "[no_signup_explainer]\n"
    "[tools_browse no_signup=\"1\"]\n"
    "[newsletter_form]"
)

EXCERPT = (
    "Tools you can use right now, no sign-up required — hand-reviewed like "
    "every listing here, with our own in-house tools clearly marked."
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
    existing = call("GET", "/pages?slug=no-signup&status=publish,draft,private")
    if isinstance(existing, list) and existing:
        print(f"Page already exists: id={existing[0]['id']} -> {existing[0]['link']}")
        print("Not creating a duplicate. Delete it first if you want to recreate it.")
        raise SystemExit(0)

    res = call("POST", "/pages", {
        "title": "No Sign-Up Tools",
        "slug": "no-signup",
        "status": "publish",
        "content": CONTENT,
        "excerpt": EXCERPT,
    })
    pid = res.get("id")
    if not pid:
        print("FAIL:", json.dumps(res)[:400])
        raise SystemExit(1)
    print(f"OK id={pid} -> {res.get('link')}")
