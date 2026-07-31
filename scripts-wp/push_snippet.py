"""Upload a PHP file as a Code Snippet, activate it, then verify the site."""
import os, json, subprocess, sys, tempfile, time

BASE = "https://thedesigntools.site/wp-json/code-snippets/v1"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
PW = os.environ["WP_APP_PASSWORD"]


def curl(method, url, payload=None):
    args = ["curl", "-s", "-X", method, url, "-u", f"{USER}:{PW}"]
    fn = None
    if payload is not None:
        with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as f:
            json.dump(payload, f)
            fn = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fn}"]
    r = subprocess.run(args, capture_output=True, text=True)
    if fn:
        os.unlink(fn)
    try:
        return json.loads(r.stdout)
    except json.JSONDecodeError:
        return {"_raw": r.stdout[:400]}


def site_ok():
    r = subprocess.run(
        ["curl", "-s", "-o", "/dev/null", "-w", "%{http_code}",
         f"https://thedesigntools.site/?probe={int(time.time())}"],
        capture_output=True, text=True)
    return r.stdout.strip()


def push(path, name, desc, existing_id=None):
    code = open(path).read()
    payload = {"name": name, "desc": desc, "code": code,
               "scope": "front-end", "active": False, "priority": 10}
    if existing_id:
        res = curl("POST", f"{BASE}/snippets/{existing_id}", payload)
    else:
        res = curl("POST", f"{BASE}/snippets", payload)
    sid = res.get("id")
    if not sid:
        print(f"  UPLOAD FAILED: {str(res)[:300]}")
        return None
    print(f"  uploaded inactive (id {sid})")

    act = curl("POST", f"{BASE}/snippets/{sid}", {"active": True})
    code_ok = act.get("active")
    time.sleep(1)
    status = site_ok()
    print(f"  active={code_ok}  site HTTP {status}")
    if status != "200":
        print("  !! site unhealthy — deactivating")
        curl("POST", f"{BASE}/snippets/{sid}", {"active": False})
        print(f"  rolled back, site now HTTP {site_ok()}")
        return None
    return sid


if __name__ == "__main__":
    here = os.path.dirname(os.path.abspath(__file__))
    print(f"Baseline site: HTTP {site_ok()}")
    ids = {}
    print("\n[1/2] Design system CSS")
    ids["css"] = push(os.path.join(here, "snippet_css.php"),
                      "Design system (CSS + filters)",
                      "All front-end styling and the browse-page filter script.")
    print("\n[2/2] Tool rendering")
    ids["ui"] = push(os.path.join(here, "snippet_ui.php"),
                     "Tool rendering (cards, single, shortcodes)",
                     "Card markup, single-tool layout, [tools_grid] / [tools_browse] / [tool_stats].")
    with open(os.path.join(here, "snippet_ids.json"), "w") as f:
        json.dump(ids, f, indent=2)
    print(f"\nFinal: HTTP {site_ok()}  ids={ids}")
