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
    res = api("POST", f"/snippets/{sid}", {"code": new})
    if not res.get("id"):
        print("  PUSH FAILED:", str(res)[:250])
        return False
    print(f"  pushed {len(new)} bytes")

    time.sleep(2)
    h = health()
    print("  health:", h)
    if ok(h):
        print("  purge:", purge())
        print("  health (plain urls, what visitors get):", health(bust=False))
        print("  OK")
        return True

    print("  !! UNHEALTHY — restoring backup")
    api("POST", f"/snippets/{sid}", {"code": backup})
    time.sleep(2)
    print("  after rollback:", health())
    return False


if __name__ == "__main__":
    here = "/Users/diegobaez/Documents/thedesigntools.site/scripts-wp"
    print("baseline:", health())
    jobs = [
        (10, f"{here}/snippet_seo.php", "SEO: breadcrumbs, FAQ schema, meta dedup"),
        (7,  f"{here}/snippet_ui.php",  "UI: discipline top-level ancestor fix"),
        (9,  f"{here}/snippet_css_v2.php", "CSS: light default, deals dark contrast"),
    ]
    results = {}
    for sid, path, label in jobs:
        results[sid] = deploy(sid, path, label)
        if not results[sid]:
            print(f"\nSTOPPING: snippet {sid} failed and was rolled back.")
            break
    print("\nresults:", results)
    print("final health:", health())
