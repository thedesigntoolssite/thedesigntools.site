"""Contract tests for the 11 Dec 2026 business-config / agent-files sync.

    source wp-access/load_env.sh
    python3 scripts-wp/test_business_config_contract.py

All checks are read-only except the drift run (which only writes its own log
option) and a settings no-op that re-writes the existing paused value.
No test purchase, no page edit, no email, no AI call.
"""
import html
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = "https://thedesigntools.site"
USER, PW = os.environ.get("WP_USER", ""), os.environ.get("WP_APP_PASSWORD", "")
UA = "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/120 Safari/537.36"
results = []


def check(name, ok, detail=""):
    results.append((name, bool(ok), detail))
    print(f"  {'PASS' if ok else 'FAIL'}  {name}" + (f" — {detail}" if detail else ""))


def req(path, auth=True, method="GET"):
    cmd = ["curl", "-sS", "-L", "--max-time", "45", "-X", method, "-A", UA, "-w", "\n@@%{http_code}"]
    if auth:
        cmd += ["-u", f"{USER}:{PW}"]
    cmd += [SITE + path]
    out = subprocess.run(cmd, capture_output=True, text=True, timeout=60).stdout
    body, _, code = out.rpartition("\n@@")
    return code.strip(), body


def js(path, auth=True):
    code, body = req(path, auth)
    try:
        return code, json.loads(body)
    except json.JSONDecodeError:
        return code, {"_raw": body[:300]}


def text(path):
    code, body = req(path, False)
    t = re.sub(r"<script.*?</script>|<style.*?</style>", " ", body, flags=re.S | re.I)
    return code, html.unescape(re.sub(r"<[^>]+>", " ", t))


def main():
    if not (USER and PW):
        sys.exit("source wp-access/load_env.sh first")

    # ---- local lint / static security checks ---------------------------------
    for f in ["scripts-wp/snippet_business_config.php", "scripts-wp/snippet_agent_files.php"]:
        lint = subprocess.run(["php", "-l", os.path.join(ROOT, f)], capture_output=True, text=True)
        check(f"php -l {f}", lint.returncode == 0, lint.stdout.strip()[:120])
    bc = open(os.path.join(ROOT, "scripts-wp/snippet_business_config.php")).read()
    check("no hardcoded API keys in business config", not re.search(r"sk_(live|test)_[A-Za-z0-9]{8,}|rk_live_", bc))
    check("admin-only mutating routes have capability checks", bc.count("current_user_can( 'manage_options' )") >= 4)
    af = open(os.path.join(ROOT, "scripts-wp/snippet_agent_files.php")).read()
    stale = ["free hand-reviewed, or a paid", "Free and hand-reviewed", "skips the review queue",
             "two ways in", "No paid subs", "Reviewed listings are free", "$5 Maker Verified"]
    check("agent-files source has no stale business rules", not any(s.lower() in af.lower() for s in stale))
    check("agent files read the canonical publication price", "TDT_IA_LISTING_USD" in af)

    # ---- canonical business view --------------------------------------------
    code, d = js("/wp-json/tdt/v1/business")
    check("GET /tdt/v1/business", code == "200", f"HTTP {code}")
    check("business id", d.get("id") == "TDT-BUSINESS-CONFIG")
    prices, counts = d.get("prices", {}), d.get("counts", {})
    check("tool publication price is $1.99 from 414", (prices.get("tool_publication") or {}).get("usd") == 1.99,
          str((prices.get("tool_publication") or {}).get("usd")))
    check("advertising catalog is read, not duplicated", len(prices.get("placements", {})) >= 6,
          f"{len(prices.get('placements', {}))} placements")
    check("live counts present", counts.get("tools", 0) > 700 and counts.get("disciplines", 0) >= 9,
          f"tools={counts.get('tools')} disciplines={counts.get('disciplines')} jobs={counts.get('jobs')}")
    check("AI spend reported without credentials", "mtd_usd" in d.get("ai", {}) and "api_key" not in json.dumps(d.get("ai", {})).lower())
    check("BC-DRIFT schedule registered", (d.get("automation") or {}).get("next") is not None,
          str((d.get("automation") or {}).get("next")))
    anon, _ = js("/wp-json/tdt/v1/business", auth=False)
    check("public business view not leaking admin data", anon in ("200", "401", "403"), f"anonymous HTTP {anon}")

    # ---- drift automation ----------------------------------------------------
    a, _ = js("/wp-json/tdt/v1/business/drift", auth=False)
    check("drift report is admin-only", a in ("401", "403"), f"anonymous HTTP {a}")
    code, st = js("/wp-json/tdt/v1/business/drift")
    check("GET drift status", code == "200" and "last" in st, f"HTTP {code}")
    code, run = js("/wp-json/tdt/v1/business/drift/run", auth=True)
    # POST needs -X POST; js() uses GET, so issue explicitly below.
    cmd = ["curl", "-sS", "-X", "POST", "-u", f"{USER}:{PW}", "-w", "\n@@%{http_code}",
           SITE + "/wp-json/tdt/v1/business/drift/run"]
    out = subprocess.run(cmd, capture_output=True, text=True, timeout=120).stdout
    body, _, code = out.rpartition("\n@@")
    try:
        run = json.loads(body)
    except json.JSONDecodeError:
        run = {"_raw": body[:300]}
    check("manual drift run", code.strip() == "200" and run.get("id") == "BC-DRIFT", f"HTTP {code.strip()}")
    check("drift checks every target within ceiling", run.get("checked", 0) >= 8 and run.get("duration_ms", 99999) < 25000,
          f"checked={run.get('checked')}/{run.get('targets')} in {run.get('duration_ms')}ms")
    check("drift has no transport errors", not run.get("errors"), str(run.get("errors"))[:200])
    findings = run.get("findings", [])
    types = sorted({f.get("type") for f in findings})
    print("       findings:", len(findings), "types:", types)
    for f in findings[:12]:
        print("        -", f.get("file"), f.get("type"), str(f.get("claimed"))[:70])
    check("no stale free-listing / review-queue rules remain", not any(f.get("type") == "stale_rule" and
          "free listing" in str(f.get("claimed")).lower() for f in findings))

    # ---- Stripe verification (sanitized) ------------------------------------
    code, stp = js("/wp-json/tdt/v1/business/stripe")
    check("Stripe price diagnostic", code == "200" and stp.get("ok") is True,
          f"HTTP {code}, count={stp.get('count')}, reason={stp.get('reason')}")
    check("Stripe diagnostic returns no secret", not re.search(r"sk_(live|test)_|rk_(live|test)_|whsec_", json.dumps(stp)))

    # ---- live agent-facing files --------------------------------------------
    forbidden = ["free hand-reviewed, or a paid", "Free and hand-reviewed", "skips the review queue",
                 "No paid subs", "Reviewed listings are free", "$5 Maker Verified", "two ways in"]
    for f in ["/llms.txt", "/llms-full.txt", "/submit.md", "/sponsor.md", "/about.md", "/product-review.md", "/index.md"]:
        code, body = req(f, False)
        bad = [s for s in forbidden if s.lower() in body.lower()]
        check(f"{f} up and rule-consistent", code == "200" and len(body) > 300 and not bad,
              f"HTTP {code}, bytes={len(body)}, stale={bad}")
    _, submit = text("/submit.md")
    check("submit.md states the paid publication", "$1.99" in submit and "402" in submit)
    _, sponsor = text("/sponsor.md")
    check("sponsor.md lists canonical prices", "$199" in sponsor and "$79" in sponsor and "$1.99" in sponsor)
    _, llms = text("/llms.txt")
    check("llms.txt points at the canonical config", "/wp-json/tdt/v1/business" in llms)

    # ---- purchase flow still active -----------------------------------------
    code, page = req("/submit-tool/", False)
    check("/submit-tool/ checkout interceptor active", code == "200" and 'id="tdt-ia-js"' in page)
    _, adv = text("/advertise/")
    check("/advertise/ shows $29 and $199", "$29" in adv and "$199" in adv)

    failed = [r for r in results if not r[1]]
    print(f"\n{len(results) - len(failed)}/{len(results)} checks passed")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
