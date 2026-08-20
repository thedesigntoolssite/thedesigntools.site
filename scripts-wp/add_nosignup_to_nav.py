"""Add a "No Sign-Up Tools" link to the primary navigation, positioned right
after "Open Source" (same style/prominence).

Finds the nav automatically by scanning all wp_navigation posts for one whose
content contains an "Open Source" nav-link block pointing at /open-source/,
then inserts a matching block for /no-signup/ immediately after it. Safer
than hardcoding a navigation ID, which can change.

Run with:
    export WP_USER='tdt-editorial'
    export WP_APP_PASSWORD='<the tdt-editorial application password>'
    python3 add_nosignup_to_nav.py
"""
import os, json, subprocess, tempfile, re

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"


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
        return {"_raw": r.stdout[:400]}


if __name__ == "__main__":
    navs = call("GET", "/navigation?status=publish,draft,private,future&per_page=50&context=edit")
    if not isinstance(navs, list):
        print("FAIL fetching navigation list:", json.dumps(navs)[:400])
        raise SystemExit(1)

    if not navs:
        print("Empty list with status filter — retrying with no status filter (defaults to publish).")
        navs = call("GET", "/navigation?per_page=50&context=edit")
        if not isinstance(navs, list):
            print("FAIL fetching navigation list (retry):", json.dumps(navs)[:400])
            raise SystemExit(1)

    target = None
    for nav in navs:
        content = nav.get("content", {}).get("raw", "") or ""
        if "/open-source/" in content and "Open Source" in content:
            target = nav
            break

    if not target:
        print("Could not find a navigation menu containing an Open Source link.")
        print(f"Found {len(navs)} navigation menu(s): " + ", ".join(f"id={n['id']} status={n.get('status')}" for n in navs))
        for n in navs:
            c = n.get("content", {}).get("raw", "") or ""
            print(f"  id={n['id']} content length={len(c)}, contains 'Open Source': {'Open Source' in c}")
        print("Inspect manually and adjust this script's matching logic.")
        raise SystemExit(1)

    content = target["content"]["raw"]
    nid = target["id"]
    print(f"Found nav id={nid}, {len(content)} bytes")

    if "/no-signup/" in content:
        print("Nav already contains a /no-signup/ link. Not modifying.")
        raise SystemExit(0)

    # Match the exact Open Source nav-link block and duplicate its shape,
    # swapping label/url. Gutenberg nav-link blocks look like:
    # <!-- wp:navigation-link {"label":"Open Source","url":"https://thedesigntools.site/open-source/",...} /-->
    m = re.search(r'<!--\s*wp:navigation-link\s*(\{[^}]*"Open Source"[^}]*\})\s*/-->', content)
    if not m:
        print("Found the nav but couldn't isolate the Open Source block with the expected regex.")
        print("Raw content saved to nav_raw.html for manual inspection.")
        open("nav_raw.html", "w").write(content)
        raise SystemExit(1)

    block_attrs = json.loads(m.group(1))
    new_attrs = dict(block_attrs)
    new_attrs["label"] = "No Sign-Up Tools"
    new_attrs["url"] = "https://thedesigntools.site/no-signup/"
    if "id" in new_attrs:
        del new_attrs["id"]  # let WP assign its own post ID reference state if any

    new_block = f'<!-- wp:navigation-link {json.dumps(new_attrs)} /-->'
    insert_at = m.end()
    new_content = content[:insert_at] + "\n" + new_block + content[insert_at:]

    res = call("POST", f"/navigation/{nid}", {"content": new_content})
    if res.get("id") == nid:
        print(f"OK updated nav id={nid} — added 'No Sign-Up Tools' link after 'Open Source'")
    else:
        print("FAIL updating nav:", json.dumps(res)[:400])
