"""Update live Code Snippets with backup-and-rollback.

These snippets are already active, so a fatal in new code takes the site down
immediately. Each one is therefore: back up the live code, push, health-check
several page types, and restore the backup if anything stops returning 200.
"""
import json, os, subprocess, sys, tempfile, time

BASE = "https://thedesigntools.site/wp-json/code-snippets/v1"
USER = os.environ["WP_USER"]
PW = os.environ["WP_APP_PASSWORD"]

PROBES = [
    ("home", "https://thedesigntools.site/"),
    ("tool", "https://thedesigntools.site/tools/figma/"),
    ("blog", "https://thedesigntools.site/blog/"),
    ("archive", "https://thedesigntools.site/discipline/graphic-design/"),
    ("browse", "https://thedesigntools.site/tools/"),
    ("altpage", "https://thedesigntools.site/solidworks-alternatives/"),
    ("post", "https://thedesigntools.site/mcp-servers-designers-engineers-cad/"),
    ("freetool", "https://thedesigntools.site/design-system-generator/"),
]


def api(method, path, payload=None):
    args = ["curl", "-s", "-X", method, BASE + path, "-u", f"{USER}:{PW}", "--max-time", "60"]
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


def purge():
    """LiteSpeed caches pages for 7 days. Without this a deploy changes nothing
    a visitor can see, while cache-busted checks show it working perfectly —
    which is exactly how a font rollout got reported as live while every real
    visitor still got the old stylesheet. Purge, then verify on PLAIN urls."""
    r = subprocess.run(
        ["curl", "-s", "-X", "POST", "https://thedesigntools.site/wp-json/tdt/v1/purge",
         "-u", f"{USER}:{PW}", "--max-time", "60"],
        capture_output=True, text=True, stdin=subprocess.DEVNULL)
    time.sleep(4)
    # A single purge does not always reach every cached page.
    subprocess.run(
        ["curl", "-s", "-X", "POST", "https://thedesigntools.site/wp-json/tdt/v1/purge",
         "-u", f"{USER}:{PW}", "--max-time", "60"],
        capture_output=True, text=True, stdin=subprocess.DEVNULL)
    time.sleep(3)
    return r.stdout.strip()[:80]


def health(bust=True):
    """bust=True for liveness during deploy; bust=False to see what a real
    visitor actually receives."""
    out = {}
    for name, url in PROBES:
        u = f"{url}?hc={int(time.time()*1000)}" if bust else url
        r = subprocess.run(
            ["curl", "-s", "-o", "/dev/null", "-w", "%{http_code}", u, "--max-time", "30"],
            capture_output=True, text=True, stdin=subprocess.DEVNULL)
        out[name] = r.stdout.strip()
    return out


def ok(h):
    return all(v == "200" for v in h.values())


def deploy(sid, path, label):
    print(f"\n=== snippet {sid}: {label} ===")
    live = api("GET", f"/snippets/{sid}")
    backup = live.get("code")
    if not backup:
        print("  ABORT: could not read live code for backup:", str(live)[:200])
        return False
    open(f"backup_{sid}.php", "w").write(backup)
    print(f"  backed up {len(backup)} bytes -> backup_{sid}.php")

    new = open(path).read()
    res = api("POST", f"/snippets/{sid}", {"code": new, "active": True})
    if not res.get("id"):
        print("  PUSH FAILED:", str(res)[:250])
        return False
    print(f"  pushed {len(new)} bytes")

    # The REST API silently sets active=false on any update that omits
    # "active" from the payload — this doesn't 500, doesn't 4xx, and the
    # page-level health probes below still all return 200 because the page
    # just renders without that snippet's output. A real fatal DOES show up
    # here as a populated code_error even though "active" was requested,
    # because Code Snippets refuses to activate broken code. Either case
    # means the deploy didn't actually take and must roll back — checking
    # this response is the only way to catch it; HTTP status can't.
    if res.get("code_error") or not res.get("active"):
        print("  PUSH REJECTED (code_error or not active):", str(res.get("code_error"))[:250])
        api("POST", f"/snippets/{sid}", {"code": backup, "active": True})
        time.sleep(2)
        print("  after rollback:", health())
        return False

    time.sleep(2)
    h = health()
    print("  health:", h)
    if ok(h):
        print("  purge:", purge())
        print("  health (plain urls, what visitors get):", health(bust=False))
        print("  OK")
        return True

    print("  !! UNHEALTHY — restoring backup")
    api("POST", f"/snippets/{sid}", {"code": backup, "active": True})
    time.sleep(2)
    print("  after rollback:", health())
    return False


if __name__ == "__main__":
    here = "/Users/diegobaez/Documents/thedesigntools.site/scripts-wp"
    print("baseline:", health())

    # Single-snippet deploy, e.g.:
    #   python3 deploy_snippet.py --snippet 11 scripts-wp/snippet_elementor.php "Elementor widgets"
    if len(sys.argv) >= 3 and sys.argv[1] == "--snippet":
        sid = int(sys.argv[2])
        path = sys.argv[3]
        label = sys.argv[4] if len(sys.argv) > 4 else os.path.basename(path)
        ok = deploy(sid, path, label)
        print("final health:", health())
        sys.exit(0 if ok else 1)

    # Guard: an unrecognized CLI shape falls through to the default jobs list
    # below, which can push stale local copies of unrelated snippets (that is
    # exactly how 329/322 were briefly regressed on 1 Oct 2026). Require an
    # explicit --jobs flag for the batch path.
    if len(sys.argv) > 1 and sys.argv[1] != "--jobs":
        print(f"Usage: {sys.argv[0]} --snippet <id> <file> [label]\n"
              f"       {sys.argv[0]} --jobs   (runs the fixed default list below)")
        sys.exit(2)

    # NOTE: the live site keeps NEWER snippet copies under different ids
    # (the old ids 7/9/11 are inactive leftovers). Always deploy to the ACTIVE
    # id for each file, and re-sync the repo file from the live snippet first:
    #   python3 deploy_snippet.py --snippet <id> scripts-wp/<file> "<label>"
    #   (or sync with: curl .../code-snippets/v1/snippets/<id> -> file)
    jobs = [
        (329, f"{here}/snippet_ui.php",  "Tool rendering (discipline switcher)"),
        (322, f"{here}/snippet_elementor.php", "Elementor widgets (SVG category tiles)"),
        (333, f"{here}/snippet_css_v2.php", "Design system v2 (SEO components)"),
    ]
    results = {}
    for sid, path, label in jobs:
        results[sid] = deploy(sid, path, label)
        if not results[sid]:
            print(f"\nSTOPPING: snippet {sid} failed and was rolled back.")
            break
    print("\nresults:", results)
    print("final health:", health())
