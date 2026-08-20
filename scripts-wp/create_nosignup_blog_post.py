"""Create the companion blog post for /no-signup/ — "25 Design Tools You Can
Use Without Signing Up" — funneling long-tail search traffic into the
landing page via internal links to individual tool pages.

Run with:
    export WP_USER='tdt-editorial'
    export WP_APP_PASSWORD='<the tdt-editorial application password>'
    python3 create_nosignup_blog_post.py
"""
import os, json, subprocess, tempfile

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"

CONTENT = open(
    "/private/tmp/claude-501/-Users-diegobaez-Documents-thedesigntools-site/"
    "5dd94e18-aa02-44a5-bd6a-e06fbac8d096/scratchpad/nosignup_post.html",
    encoding="utf-8",
).read()

EXCERPT = (
    "25 hand-reviewed tools you can use right now with no account, no email "
    "and nothing saved to a server — sketching, vector work, pixel art, "
    "hardware and the five tools we built ourselves."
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
    existing = call("GET", "/posts?slug=no-signup-design-tools&status=publish,draft,private")
    if isinstance(existing, list) and existing:
        print(f"Post already exists: id={existing[0]['id']} -> {existing[0]['link']}")
        raise SystemExit(0)

    res = call("POST", "/posts", {
        "title": "25 Design Tools You Can Use Without Signing Up",
        "slug": "no-signup-design-tools",
        "status": "publish",
        "content": CONTENT,
        "excerpt": EXCERPT,
    })
    pid = res.get("id")
    if not pid:
        print("FAIL:", json.dumps(res)[:400])
        raise SystemExit(1)
    print(f"OK id={pid} -> {res.get('link')}")
