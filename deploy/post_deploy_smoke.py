#!/usr/bin/env python3
"""Read-only post-deploy smoke check. GETs only; never writes to the site.

Usage: python3 deploy/post_deploy_smoke.py --base https://thedesigntools.site
"""
import argparse
import json
import ssl
import sys
import urllib.error
import urllib.request

# Read-only smoke only. This sandbox's Python has no local CA bundle for the
# live host, so verification is skipped here; do not use this script for anything
# sensitive. On a normal machine remove the context argument.
_CTX = ssl._create_unverified_context()

PATHS = [
    "/en/submit-tool/",
    "/en/suggest-tool/",
    "/tools/visualos/",
    "/editorial-policy/",
    "/wp-json/tdt-sugg/v1/spec",
    "/wp-json/tdt/v1/business",
    "/submit.md",
]


def get(base, path):
    req = urllib.request.Request(base.rstrip("/") + path, headers={"User-Agent": "tdt-journey-smoke/1.0"})
    try:
        with urllib.request.urlopen(req, timeout=15, context=_CTX) as r:
            return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        return e.code, ""
    except Exception as e:  # noqa: BLE001 - smoke script only
        return 0, str(e)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--base", required=True)
    args = ap.parse_args()
    bad = []
    for path in PATHS:
        code, body = get(args.base, path)
        ok = code == 200
        print(("PASS" if ok else "FAIL"), code, path)
        if not ok:
            bad.append(path)
            continue
        if path == "/wp-json/tdt-sugg/v1/spec":
            try:
                spec = json.loads(body)
            except ValueError:
                print("  FAIL spec is not JSON"); bad.append(path); continue
            text = json.dumps(spec)
            if "ui-ux" in text:
                print("  FAIL stale ui-ux category hint"); bad.append(path)
            if "5 days" not in spec.get("decision_by", ""):
                print("  FAIL timing promise missing from decision_by"); bad.append(path)
        if path.endswith("submit-tool/") and "Continue to payment" not in body:
            print("  FAIL submit button missing"); bad.append(path)
        if path.endswith("suggest-tool/") and "Suggest this tool" not in body:
            print("  FAIL suggest button missing"); bad.append(path)
    print("\n" + ("SMOKE FAIL: " + ", ".join(bad) if bad else "SMOKE PASS"))
    return 1 if bad else 0


if __name__ == "__main__":
    sys.exit(main())
